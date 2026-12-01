<?php
declare(strict_types=1);
require dirname(__DIR__).'/src/bootstrap.php';
require dirname(__DIR__).'/src/portals.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
session_name('carewell_portals_'.substr(hash('sha256',setting('db_host').'|'.setting('db_port').'|'.setting('db_name','carewell')),0,16));
session_set_cookie_params(['httponly'=>true,'samesite'=>'Strict','secure'=>!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS']!=='off','path'=>'/']);
ini_set('session.use_strict_mode','1');
session_start();
class RequestError extends RuntimeException {}
function reject(int $status,string $message): never { throw new RequestError($message,$status); }
function respond(mixed $data): never { echo json_encode($data,JSON_THROW_ON_ERROR);exit; }
function limited(string $value,int $size): bool { return mb_strlen($value)<=$size; }
function verifyUserInput(array $d,array $allowed): void {
 if(empty(trim($d['name']??''))||!limited($d['name'],120)||!filter_var($d['email']??'',FILTER_VALIDATE_EMAIL)||!limited($d['email'],190)||strlen($d['password']??'')<12||strlen($d['password'])>72||!in_array($d['role']??'',$allowed,true))reject(422,'Enter a name, valid email, role and a password of 12–72 bytes.');
}
function logChange(string $action,string $kind,int $id):void{
 global $hid,$actor;query('INSERT INTO audit(hospital_id,actor,action,kind,record_id) VALUES(?,?,?,?,?)',[$hid,$actor['name'],$action,$kind,$id]);
}
function validateRecord(string $kind,array $input,array $def,int $id): array {
 global $hid;
 $out=[];
 foreach($def['fields'] as $field){
  $v=trim((string)($input[$field]??''));
  if($v===''&&in_array($field,$def['required'],true))reject(422,"Please complete $field.");
  $max=['address'=>255,'description'=>255,'notes'=>4000,'result'=>4000,'instructions'=>4000,'findings'=>4000,'plan'=>4000,'phone'=>40][$field]??120;
  if(!limited($v,$max))reject(422,"Value too long for $field.");
  if($v!==''&&isset($def['choices'][$field])&&!in_array($v,$def['choices'][$field],true))reject(422,"Invalid $field.");
  if($field==='follow_up'&&$v===''){ $out[$field]=null; continue; }
  if(in_array($field,['dob','date','follow_up'],true)){
   $date=DateTime::createFromFormat('!Y-m-d',$v);
   if(!$date||$date->format('Y-m-d')!==$v||($field==='dob'&&$v>date('Y-m-d')))reject(422,'Enter a valid date.');
  }
  if($field==='time'&&!preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/D',$v))reject(422,'Enter a valid time.');
  if(in_array($field,['amount','price'],true)&&!preg_match('/^\d{1,9}(\.\d{1,2})?$/D',$v))reject(422,'Enter a non-negative amount with at most two decimal places.');
  if(in_array($field,['reorder','quantity'],true)&&!preg_match('/^\d{1,9}$/D',$v))reject(422,'Enter a non-negative whole number.');
  if(in_array($field,['patient','doctor'],true)&&!query("SELECT id FROM {$field}s WHERE hospital_id=? AND id=?",[$hid,$v])->fetch())reject(422,"Select an existing $field.");
  $out[$field]=$v;
 }
 if($kind==='encounters'&&$out['follow_up']&&$out['follow_up']<$out['date'])reject(422,'Follow-up must be on or after the visit.');
 if($kind==='appointments'&&$out['status']!=='Cancelled'&&query("SELECT id FROM appointments WHERE hospital_id=? AND id<>? AND date=? AND time=? AND status<>'Cancelled' AND (patient=? OR doctor=?)",[$hid,$id,$out['date'],$out['time'],$out['patient'],$out['doctor']])->fetch())reject(409,'The doctor or patient already has a booking at this time.');
 if($kind==='admissions'&&$out['status']==='Admitted'&&query("SELECT id FROM admissions WHERE hospital_id=? AND id<>? AND status='Admitted' AND (bed=? OR patient=?)",[$hid,$id,$out['bed'],$out['patient']])->fetch())reject(409,'The patient or bed already has an active admission.');
 if($kind==='laboratory'&&$out['status']==='Completed'&&!$out['result'])reject(422,'Record a result before completing the test.');
 return $out;
}
try {
 $db=connectDb();$cat=catalog();$action=$_GET['action']??'state';
 $demo=setting('demo')==='1'&&in_array($_SERVER['REMOTE_ADDR']??'',['127.0.0.1','::1'],true);
 $post=$_SERVER['REQUEST_METHOD']==='POST';
 if(!$post&&!in_array($action,['session','state'],true))reject(405,'Use POST.');
 $_SESSION['token']??=bin2hex(random_bytes(32));
 if($post){
  if(!hash_equals($_SESSION['token'],$_SERVER['HTTP_X_CSRF_TOKEN']??''))reject(403,'Refresh the page before continuing.');
  $raw=file_get_contents('php://input',false,null,0,50001);
  if(strlen($raw)>50000)reject(413,'Request too large.');
  $d=json_decode($raw,true);if(!is_array($d))reject(400,'Invalid request.');
 }
 if(isset($_SESSION['last'])&&time()-$_SESSION['last']>28800)unset($_SESSION['user'],$_SESSION['hospital']);
 $actor=isset($_SESSION['user'])?query('SELECT id,name,email,role,hospital_id FROM users WHERE id=? AND active=1',[$_SESSION['user']])->fetch():null;
 $hid=(int)($actor && $actor['role']==='Super Admin'?($_SESSION['hospital']??$actor['hospital_id']):($actor['hospital_id']??0));
 if($actor)$_SESSION['last']=time();
 if($action==='session')respond(['account'=>$actor?:null,'demo'=>$demo,'token'=>$_SESSION['token'],'today'=>date('Y-m-d')]);
 if($action==='login'){
  $bucket=hash('sha256',$_SERVER['REMOTE_ADDR']??'local');$limit=query('SELECT * FROM login_limits WHERE bucket=?',[$bucket])->fetch();
  if($limit&&$limit['expires']>time()&&$limit['failures']>=10)reject(429,'Try again in 10 minutes.');
  $portal=$d['portal']??null;
  $entry=($demo&&!empty($d['demo']))?query('SELECT u.* FROM portal_demos p JOIN users u ON u.id=p.user_id WHERE p.role=? AND u.active=1',[$portal??'Super Admin'])->fetch():query('SELECT * FROM users WHERE email=? AND active=1',[$d['email']??''])->fetch();
  if(!$entry||($portal!==null&&!portalRoleAllows($portal,$entry['role']))||!(($demo&&!empty($d['demo']))||password_verify($d['password']??'',$entry['password_hash']))){
   query('INSERT INTO login_limits VALUES(?,1,?) ON DUPLICATE KEY UPDATE failures=IF(expires<UNIX_TIMESTAMP(),1,failures+1),expires=?',[$bucket,time()+600,time()+600]);reject(401,'Email or password is incorrect.');
  }
  query('DELETE FROM login_limits WHERE bucket=?',[$bucket]);session_regenerate_id(true);$_SESSION=['user'=>$entry['id'],'hospital'=>$entry['hospital_id'],'last'=>time(),'token'=>bin2hex(random_bytes(32))];respond(['ok'=>true]);
 }
 if(!$actor)reject(401,'Please sign in.');
 $role=$actor['role'];$admin=in_array($role,['Super Admin','Administrator'],true);
 if($action==='logout'){$_SESSION=[];session_destroy();respond(['ok'=>true]);}
 if($action==='switch'){
  if($role!=='Super Admin')reject(403,'Super Admin access required.');
  $h=query('SELECT id FROM hospitals WHERE id=?',[$d['hospital']??0])->fetch();if(!$h)reject(404,'Hospital unavailable.');
  $_SESSION['hospital']=$h['id'];respond(['ok'=>true]);
 }
 $hospital=query('SELECT * FROM hospitals WHERE id=?',[$hid])->fetch();
 $cat['definitions']['admissions']['choices']['bed']=array_map(fn($n)=>sprintf('Bed %02d',$n),range(1,(int)$hospital['capacity']));
 $link=query('SELECT patient,doctor FROM portal_links WHERE user_id=? AND hospital_id=?',[$actor['id'],$hid])->fetch()?:[];
 if(in_array($role,['Patient','Doctor'],true)&&!$link)reject(403,'A linked profile is required.');
 if($action==='state'){
  $state=['hospital'=>$hospital,'definitions'=>$cat['definitions'],'writable'=>$cat['roles'][$role]];
  foreach($cat['access'][$role] as $k)$state[$k]=portalRecords($k,$hid,$role,$link);
  if($role==='Doctor')$state['prescribing_visits']=prescribingVisits($hid,(int)$link['doctor']);
  if($role==='Doctor')$state['medicines']=query('SELECT id,name,unit FROM pharmacy WHERE hospital_id=? ORDER BY name',[$hid])->fetchAll();
  if($admin)$state['portal_links']=query('SELECT patient,doctor FROM portal_links WHERE hospital_id=?',[$hid])->fetchAll();
  if(in_array('pharmacy',$cat['access'][$role],true))$state['movements']=query('SELECT * FROM stock_movements WHERE hospital_id=? ORDER BY id DESC LIMIT 500',[$hid])->fetchAll();
  if($admin){$state['staff']=query('SELECT id,name,email,role,active FROM users WHERE hospital_id=? ORDER BY id',[$hid])->fetchAll();$state['audit']=query('SELECT * FROM audit WHERE hospital_id=? ORDER BY id DESC LIMIT 100',[$hid])->fetchAll();}
  if($role==='Super Admin')$state['hospitals']=query('SELECT h.*, (SELECT COUNT(*) FROM users u WHERE u.hospital_id=h.id AND u.active=1 AND u.role<>\'Patient\') AS staff_count, (SELECT COUNT(*) FROM patients p WHERE p.hospital_id=h.id) AS patient_count, (SELECT COUNT(*) FROM admissions a WHERE a.hospital_id=h.id AND a.status=\'Admitted\') AS occupied FROM hospitals h ORDER BY name')->fetchAll();
  respond($state);
 }
 if((int)($d['hospital_id']??0)!==$hid)reject(409,'Hospital selection changed. Refresh to continue.');
 $db->beginTransaction();
 query('SELECT id FROM hospitals WHERE id=? FOR UPDATE',[$hid])->fetch();
 if($action==='cancelBooking'){
  if($role!=='Patient')reject(403,'Patient access required.');
  $id=(int)($d['id']??0);
  if(!query("UPDATE appointments SET status='Cancelled',version=version+1 WHERE hospital_id=? AND patient=? AND id=? AND status='Scheduled'",[$hid,$link['patient'],$id])->rowCount())reject(409,'Only your scheduled appointments can be cancelled.');
  logChange('Cancelled','appointments',$id);
 }elseif($action==='withdraw'){
  if($role!=='Doctor')reject(403,'Doctor access required.');
  $id=(int)($d['id']??0);
  if(!query("UPDATE prescriptions SET status='Withdrawn',version=version+1 WHERE hospital_id=? AND doctor=? AND id=? AND status='Issued'",[$hid,$link['doctor'],$id])->rowCount())reject(409,'Only your undispensed prescriptions can be withdrawn.');
  logChange('Withdrawn','prescriptions',$id);
 }elseif($action==='consult'){
  if($role!=='Doctor')reject(403,'Doctor access required.');
  $next=$d['status']??'';$previous=$next==='In progress'?['Scheduled','Checked in']:($next==='Completed'?['In progress']:[]);
  $appointment=query('SELECT status,date FROM appointments WHERE hospital_id=? AND id=? AND doctor=? FOR UPDATE',[$hid,$d['id']??0,$link['doctor']])->fetch();
  if($appointment&&$next==='In progress'&&$appointment['date']>date('Y-m-d'))reject(409,'This appointment is scheduled for a future date.');
  if(!$appointment||!in_array($appointment['status'],$previous,true))reject(409,'This appointment cannot move to the selected status.');
  query('UPDATE appointments SET status=?,version=version+1 WHERE id=?',[$next,$d['id']]);logChange('Updated','appointments',(int)$d['id']);
 }elseif($action==='patientBook'){
  if($role!=='Patient')reject(403,'Patient access required.');
  if(($d['date']??'')<date('Y-m-d')||(($d['date']??'')===date('Y-m-d')&&($d['time']??'')<=date('H:i')))reject(422,'Choose a future appointment time.');
  $values=validateRecord('appointments',['patient'=>$link['patient'],'doctor'=>$d['doctor']??'','date'=>$d['date']??'','time'=>$d['time']??'','type'=>$d['type']??'','status'=>'Scheduled'],$cat['definitions']['appointments'],0);
  query('INSERT INTO appointments(hospital_id,patient,doctor,date,time,type,status) VALUES(?,?,?,?,?,?,?)',[$hid,$values['patient'],$values['doctor'],$values['date'],$values['time'],$values['type'],$values['status']]);logChange('Booked','appointments',(int)$db->lastInsertId());
 }elseif($action==='portalAccount'){
  if(!$admin)reject(403,'Administrator access required.');
  $user=createPortalAccount($d,$hid);logChange('Linked','staff',$user);
 }elseif($action==='dispense'){
  if($role!=='Pharmacist')reject(403,'Pharmacist access required.');
  dispensePrescription($hid,(int)($d['id']??0),$actor['name']);
 }elseif($action==='hospitals'){
  if($role!=='Super Admin')reject(403,'Super Admin access required.');
  if(empty(trim($d['hospital']??''))||empty(trim($d['city']??''))||!limited($d['hospital'],120)||!limited($d['city'],120))reject(422,'Enter a hospital name and city.');
  $d['role']='Administrator';verifyUserInput($d,['Administrator']);
  $capacity=filter_var($d['capacity']??24,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>1000]]);if(!$capacity)reject(422,'Enter a capacity of 1–1000 beds.');
  query('INSERT INTO hospitals(name,city,capacity) VALUES(?,?,?)',[$d['hospital'],$d['city'],$capacity]);$new=(int)$db->lastInsertId();newUser($new,$d['name'],$d['email'],$d['password'],$d['role']);logChange('Created','hospitals',$new);
 }elseif($action==='staff'){
  if(!$admin)reject(403,'Administrator access required.');
  $allowed=['Reception','Clinician','Pharmacist'];if($role==='Super Admin')$allowed[]='Administrator';
  verifyUserInput($d,$allowed);$id=newUser($hid,$d['name'],$d['email'],$d['password'],$d['role']);logChange('Created','staff',$id);
 }elseif($action==='staffStatus'){
  if(!$admin)reject(403,'Administrator access required.');
  $member=query('SELECT id,role FROM users WHERE hospital_id=? AND id=?',[$hid,$d['id']??0])->fetch();
  if(!$member||$member['id']==$actor['id']||$member['role']==='Super Admin'||($member['role']==='Administrator'&&$role!=='Super Admin'))reject(403,'This account requires higher privileges.');
  query('UPDATE users SET active=? WHERE id=?',[(int)!empty($d['active']),$member['id']]);logChange(empty($d['active'])?'Disabled':'Enabled','staff',(int)$member['id']);
 }elseif($action==='stock'){
  if(!in_array('pharmacy',$cat['roles'][$role],true))reject(403,'Pharmacy access required.');
  $item=query('SELECT * FROM pharmacy WHERE id=? AND hospital_id=? FOR UPDATE',[$d['item']??0,$hid])->fetch();
  $qty=filter_var($d['quantity']??'',FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>999999999]]);
  $dir=$d['direction']??'';$ref=trim($d['reference']??'');
  if(!$item||!$qty||!in_array($dir,['Receive','Issue'],true)||$ref===''||!limited($ref,120))reject(422,'Enter an item, positive quantity and stock reference.');
  $balance=$item['quantity']+($dir==='Receive'?$qty:-$qty);
  if($balance<0||$balance>999999999)reject(409,'Movement exceeds the available stock or inventory limit.');
  query('UPDATE pharmacy SET quantity=?,version=version+1 WHERE hospital_id=? AND id=?',[$balance,$hid,$item['id']]);
  query('INSERT INTO stock_movements(hospital_id,item,actor,direction,quantity,balance,reference) VALUES(?,?,?,?,?,?,?)',[$hid,$item['id'],$actor['name'],$dir,$qty,$balance,$ref]);
  logChange($dir,'pharmacy',(int)$item['id']);
 }elseif($action==='save'){
  $kind=$d['kind']??'';if(!in_array($kind,$cat['roles'][$role],true))reject(403,'Access denied.');
  $id=(int)($d['id']??0);
  if($role==='Doctor'){
   $doctor=(int)$link['doctor'];
   if($kind==='prescriptions'){
    $visit=resolvePrescribingVisit($hid,$doctor,$d);
    $d['patient']=$visit['patient'];$d['date']=date('Y-m-d');
   }
   if(!in_array((int)($d['patient']??0),array_map('intval',careTeamPatients($hid,$doctor)),true))reject(403,'Select a patient assigned to you.');
   if($id&&!query("SELECT id FROM `$kind` WHERE hospital_id=? AND id=? AND doctor=?",[$hid,$id,$doctor])->fetch())reject(403,'This record belongs to another doctor.');
   $d['doctor']=$doctor;
  }
  $obj=validateRecord($kind,$d,$cat['definitions'][$kind],$id);
  if($kind==='prescriptions'){
   if($id)reject(409,'Issued prescriptions are read-only.');
   $med=query('SELECT name FROM pharmacy WHERE hospital_id=? AND id=?',[$hid,$obj['item']])->fetch();
   if(!$med||(int)$obj['quantity']<1)reject(422,'Select a medicine and a positive quantity.');
   $obj['medicine']=$med['name'];
  }
  if($kind==='pharmacy'&&$id){$current=query('SELECT quantity FROM pharmacy WHERE hospital_id=? AND id=?',[$hid,$id])->fetch();if($current&&(int)$obj['quantity']!==(int)$current['quantity'])reject(422,'Use a stock movement to change quantity.');}
  if($id&&in_array($kind,['appointments','admissions'],true)){
   $column=$kind==='appointments'?'appointment_id':'admission_id';
   if(query("SELECT prescription_id FROM prescription_visits WHERE $column=? LIMIT 1",[$id])->fetch()){
    $original=query("SELECT patient,doctor FROM `$kind` WHERE hospital_id=? AND id=?",[$hid,$id])->fetch();
    if(!$original||$original['patient']!=$obj['patient']||$original['doctor']!=$obj['doctor'])reject(409,'This visit has a signed prescription. Create a separate visit for a different patient or doctor.');
   }
  }
  if($id){$set=implode(',',array_map(fn($k)=>"`$k`=?",array_keys($obj)));
   if(!query("UPDATE `$kind` SET $set,version=version+1 WHERE hospital_id=? AND id=? AND version=?",[...array_values($obj),$hid,$id,$d['version']??0])->rowCount())reject(409,'Record changed. Close and reopen it to edit the latest version.');
  }else{$obj['hospital_id']=$hid;$fields=implode('`,`',array_keys($obj));$marks=implode(',',array_fill(0,count($obj),'?'));query("INSERT INTO `$kind` (`$fields`) VALUES ($marks)",array_values($obj));}
  $recordId=$id?:((int)$db->lastInsertId());
  if($kind==='prescriptions'){
   [$source,$visitId]=explode('-',$visit['visit']);
   query('INSERT INTO prescription_visits(prescription_id,appointment_id,admission_id) VALUES(?,?,?)',[$recordId,$source==='appointment'?$visitId:null,$source==='admission'?$visitId:null]);
  }
  logChange($id?'Updated':'Created',$kind,$recordId);
 }else reject(404,'Unknown action.');
 $db->commit();respond(['ok'=>true]);
}catch(Throwable $e){
 if(isset($db)&&$db->inTransaction())$db->rollBack();
 $duplicate=$e instanceof PDOException && ($e->errorInfo[1]??0)===1062;
 if(!$duplicate&&!($e instanceof RequestError))error_log((string)$e);
 http_response_code($e instanceof RequestError?$e->getCode():($duplicate?409:500));
 respond(['error'=>$e instanceof RequestError?$e->getMessage():($duplicate?'This email or hospital name already exists.':'The server could not complete the request.')]);
}
