<?php
function seedPortalDemos():void {
 global $db;
 if(setting('demo')!=='1')return;
 $db->beginTransaction();
 try{
  $admin=query("SELECT id,hospital_id FROM users WHERE role='Super Admin' ORDER BY id LIMIT 1 FOR UPDATE")->fetch();
  if(query("SELECT user_id FROM portal_demos WHERE role='Patient'")->fetch()){$db->commit();return;}
  $hid=(int)$admin['hospital_id'];
  $visit=query("SELECT a.patient,a.doctor,p.name AS patient_name,d.name AS doctor_name FROM appointments a JOIN patients p ON p.id=a.patient JOIN doctors d ON d.id=a.doctor WHERE a.hospital_id=? AND a.status<>'Cancelled' ORDER BY a.id LIMIT 1",[$hid])->fetch();
  if(!$visit)throw new RuntimeException('A demo appointment is required.');
  query('INSERT INTO portal_demos VALUES(?,?)',['Super Admin',$admin['id']]);
  foreach(['Patient'=>$visit['patient_name'],'Doctor'=>$visit['doctor_name'],'Pharmacist'=>'Jamie Rahman'] as $role=>$name){
   $key=strtolower($role);$id=newUser($hid,$name,$key.'.demo@carewell.local',bin2hex(random_bytes(24)),$role);
   if($role!=='Pharmacist')query("INSERT INTO portal_links(user_id,hospital_id,$key) VALUES(?,?,?)",[$id,$hid,$visit[$key]]);
   query('INSERT INTO portal_demos VALUES(?,?)',[$role,$id]);
  }
  query("INSERT INTO laboratory(hospital_id,patient,doctor,date,test,status,result) VALUES(?,?,?,?,?,'Completed',?)",[$hid,$visit['patient'],$visit['doctor'],date('Y-m-d'),'Sample laboratory report','Demonstration report. No clinical measurements recorded.']);
  $item=query('SELECT id,name FROM pharmacy WHERE hospital_id=? ORDER BY id LIMIT 1',[$hid])->fetch();
  if($item)query('INSERT INTO prescriptions(hospital_id,patient,doctor,date,item,medicine,quantity,instructions) VALUES(?,?,?,?,?,?,?,?)',[$hid,$visit['patient'],$visit['doctor'],date('Y-m-d'),$item['id'],$item['name'],1,'Demo prescription for portal preview only.']);
  $db->commit();
 }catch(Throwable $e){$db->rollBack();throw $e;}
}
