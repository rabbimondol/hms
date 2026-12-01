<?php
declare(strict_types=1);

function portalRoleAllows(string $portal,string $role): bool {
    return in_array($role,[
        'Patient'=>['Patient'], 'Doctor'=>['Doctor'], 'Pharmacist'=>['Pharmacist'],
        'Super Admin'=>['Super Admin'], 'Staff'=>['Administrator','Reception','Clinician']
    ][$portal]??[],true);
}
function careTeamPatients(int $hid,int $doctor): array {
    return query("SELECT patient FROM appointments WHERE hospital_id=? AND doctor=? AND status<>'Cancelled'
                  UNION SELECT patient FROM admissions WHERE hospital_id=? AND doctor=?
                  UNION SELECT patient FROM encounters WHERE hospital_id=? AND doctor=?",[$hid,$doctor,$hid,$doctor,$hid,$doctor])->fetchAll(PDO::FETCH_COLUMN);
}
function prescribingVisits(int $hid,int $doctor): array {
    return query("SELECT CONCAT('appointment-',id) AS visit,patient,date,time AS slot FROM appointments
                  WHERE hospital_id=? AND doctor=? AND status='In progress' AND date<=?
                  UNION ALL SELECT CONCAT('admission-',id),patient,date,bed FROM admissions
                  WHERE hospital_id=? AND doctor=? AND status='Admitted' AND date<=?
                  ORDER BY date DESC,visit",[$hid,$doctor,date('Y-m-d'),$hid,$doctor,date('Y-m-d')])->fetchAll();
}
function resolvePrescribingVisit(int $hid,int $doctor,array $input): array {
    foreach(prescribingVisits($hid,$doctor) as $visit){
        if($visit['visit']!==($input['visit']??''))continue;
        if(isset($input['patient'])&&(int)$input['patient']!==(int)$visit['patient'])reject(403,'The patient does not match this visit.');
        return $visit;
    }
    reject(403,'Choose an active consultation or admission assigned to you.');
}
function portalRecords(string $kind,int $hid,string $role,array $link): array {
    if($kind==='prescriptions'){
        $sql='SELECT r.*,v.appointment_id,v.admission_id,p.name AS patient_name,d.name AS doctor_name FROM prescriptions r LEFT JOIN prescription_visits v ON v.prescription_id=r.id JOIN patients p ON p.id=r.patient JOIN doctors d ON d.id=r.doctor WHERE r.hospital_id=?';
        $args=[$hid];
        if($role==='Doctor'||$role==='Patient'){
            $column=strtolower($role);
            $sql.=" AND r.$column=?";
            $args[]=$link[$column];
        }
        return query($sql.' ORDER BY r.id DESC',$args)->fetchAll();
    }
    if($role==='Doctor'){
        $doctor=(int)($link['doctor']??0);
        if($kind==='patients'){
            $ids=careTeamPatients($hid,$doctor);
            if(!$ids)return [];
            $marks=implode(',',array_fill(0,count($ids),'?'));
            return query("SELECT * FROM patients WHERE hospital_id=? AND id IN ($marks) ORDER BY name",[$hid,...$ids])->fetchAll();
        }
        $key=$kind==='doctors'?'id':'doctor';
        return query("SELECT * FROM `$kind` WHERE hospital_id=? AND `$key`=? ORDER BY id DESC",[$hid,$doctor])->fetchAll();
    }
    if($role==='Patient'){
        $patient=(int)($link['patient']??0);
        if($kind==='doctors')return query('SELECT id,name,department FROM doctors WHERE hospital_id=? ORDER BY name',[$hid])->fetchAll();
        if($kind==='appointments')return query('SELECT id,patient,doctor,date,time,type,status FROM appointments WHERE patient=? AND hospital_id=? ORDER BY date DESC,time',[$patient,$hid])->fetchAll();
        $key=$kind==='patients'?'id':'patient';
        $published=$kind==='laboratory'?" AND status='Completed'":'';
        return query("SELECT * FROM `$kind` WHERE hospital_id=? AND $key=? $published ORDER BY id DESC",[$hid,$patient])->fetchAll();
    }

    return query("SELECT * FROM `$kind` WHERE hospital_id=? ORDER BY id DESC",[$hid])->fetchAll();
}
function createPortalAccount(array $d,int $hid): int {
    $role=$d['role']??'';
    if(!in_array($role,['Patient','Doctor'],true))reject(422,'Select a patient or doctor profile.');
    $column=strtolower($role);
    $record=query("SELECT id,name FROM {$column}s WHERE hospital_id=? AND id=?",[$hid,$d['profile']??0])->fetch();
    if(!$record)reject(422,'The profile could not be found.');
    $d['name']=$record['name'];verifyUserInput($d,[$role]);
    if(query("SELECT user_id FROM portal_links WHERE $column=?",[$record['id']])->fetch())reject(409,'This profile already has a portal account.');
    $user=newUser($hid,$record['name'],$d['email'],$d['password'],$role);
    query("INSERT INTO portal_links(user_id,hospital_id,$column) VALUES(?,?,?)",[$user,$hid,$record['id']]);
    return $user;
}
function dispensePrescription(int $hid,int $id,string $actor):void {
    $rx=query("SELECT * FROM prescriptions WHERE hospital_id=? AND id=? FOR UPDATE",[$hid,$id])->fetch();
    if(!$rx||$rx['status']!=='Issued')reject(409,'This prescription is unavailable or already dispensed.');
    $qty=(int)$rx['quantity'];
    if(!query('UPDATE pharmacy SET quantity=quantity-?,version=version+1 WHERE hospital_id=? AND id=? AND quantity>=?',[$qty,$hid,$rx['item'],$qty])->rowCount())reject(409,'Insufficient stock to dispense this prescription.');
    $balance=query('SELECT quantity FROM pharmacy WHERE id=?',[$rx['item']])->fetchColumn();
    query('INSERT INTO stock_movements(hospital_id,item,actor,direction,quantity,balance,reference) VALUES(?,?,?,?,?,?,?)',[$hid,$rx['item'],$actor,'Issue',$qty,$balance,'Prescription RX-'.$id]);
    query("UPDATE prescriptions SET status='Dispensed',version=version+1 WHERE id=?",[$id]);
    logChange('Dispensed','prescriptions',$id);
}
