<?php
/** Run against a disposable demo instance. Each run creates a test hospital. */
declare(strict_types=1);
$url=getenv('HMS_TEST_URL');
if(!$url || !preg_match('~^http://127\.0\.0\.1:\d+$~D',$url))exit("Set HMS_TEST_URL to a disposable loopback instance.\n");
function callApi(array &$client,string $action,?array $body=null,int $expected=200):array {
 global $url;
 $headers=['Accept: application/json','Cookie: '.($client['cookie']??'')];
 if($body!==null){$headers[]='Content-Type: application/json';$headers[]='X-CSRF-Token: '.($client['token']??'');}
 $ctx=stream_context_create(['http'=>['method'=>$body===null?'GET':'POST','header'=>implode("\r\n",$headers),'content'=>$body===null?'':json_encode($body),'ignore_errors'=>true]]);
 $raw=file_get_contents("$url/api.php?action=$action",false,$ctx);
 foreach($http_response_header as $h)if(preg_match('/^Set-Cookie: ([^;]+)/i',$h,$m))$client['cookie']=$m[1];
 $code=(int)explode(' ',$http_response_header[0])[1];
 if($code!==$expected)throw new Exception("$action expected $expected, received $code: $raw");
 $res=json_decode($raw,true,512,JSON_THROW_ON_ERROR);if(isset($res['token']))$client['token']=$res['token'];return $res;
}
function check(bool $ok,string $msg):void{if(!$ok)throw new Exception($msg);echo "PASS $msg\n";}
$a=[];callApi($a,'session');callApi($a,'state',null,401);
$bad=$a;$bad['token']='bad';callApi($bad,'login',['demo'=>true],403);
callApi($a,'login',['demo'=>true]);callApi($a,'session');$initial=callApi($a,'state');
$old=$initial['hospital']['id'];$suffix=bin2hex(random_bytes(4));$pw=bin2hex(random_bytes(12));$email="admin-$suffix@example.test";
callApi($a,'hospitals',['hospital_id'=>$old,'hospital'=>"QA $suffix",'city'=>'Dhaka','name'=>'Branch Admin','email'=>$email,'password'=>$pw]);
$state=callApi($a,'state');$branch=array_values(array_filter($state['hospitals'],fn($h)=>$h['name']==="QA $suffix"))[0]['id'];
callApi($a,'switch',['hospital'=>$branch]);$st=callApi($a,'state');check(count($st['patients'])===0,'New hospital has an isolated patient directory');
$b=[];callApi($b,'session');callApi($b,'login',['email'=>$email,'password'=>$pw]);callApi($b,'session');
callApi($b,'switch',['hospital'=>$old],403);$s=callApi($b,'state');check(!isset($s['hospitals'])&&$s['hospital']['id']==$branch,'Hospital admin cannot access another hospital');
function save(array &$client,string $kind,array $row,int $expected=200):array{
 global $branch;return callApi($client,'save',['kind'=>$kind,'hospital_id'=>$branch,...$row],$expected);
}
save($b,'patients',['name'=>'Test Patient','phone'=>'01700000000','dob'=>'2000-01-01','gender'=>'Female']);
save($b,'doctors',['name'=>'Dr Test','department'=>'Cardiology','phone'=>'01800000000']);
$s=callApi($b,'state');$p=$s['patients'][0];$dr=$s['doctors'][0];$day=date('Y-m-d');
$base=['patient'=>$p['id'],'doctor'=>$dr['id'],'date'=>$day];
$ap=[...$base,'time'=>'10:00','type'=>'Consultation','status'=>'Scheduled'];
save($b,'appointments',$ap);save($b,'appointments',$ap,409);check(true,'Double booking blocked');
save($b,'appointments',[...$ap,'patient'=>$initial['patients'][0]['id']],422);check(true,'Cross-hospital patient reference blocked');
$ad=[...$base,'bed'=>'Bed 01','status'=>'Admitted'];
save($b,'admissions',$ad);save($b,'admissions',$ad,409);$s=callApi($b,'state');$rec=$s['admissions'][0];$rec['status']='Discharged';save($b,'admissions',$rec);save($b,'admissions',$ad);
save($b,'patients',[...$p,'name'=>'Updated']);save($b,'patients',$p,409);check(true,'Bed conflict, discharge and stale edit handled');
save($b,'encounters',[...$base,'reason'=>'Review','findings'=>'Recorded at visit','plan'=>'Follow up']);
save($b,'laboratory',[...$base,'test'=>'Test order','status'=>'Completed'],422);
save($b,'laboratory',[...$base,'test'=>'Test order','status'=>'Completed','result'=>'Report received']);
save($b,'billing',['patient'=>$p['id'],'date'=>$day,'description'=>'Consultation','amount'=>'1200.50','status'=>'Paid']);
save($b,'pharmacy',['name'=>'Inventory test','unit'=>'Boxes','quantity'=>5,'reorder'=>2,'price'=>'40.25']);
$s=callApi($b,'state');$med=$s['pharmacy'][0];$move=['hospital_id'=>$branch,'item'=>$med['id'],'quantity'=>3,'direction'=>'Issue','reference'=>'Test record'];
callApi($b,'stock',$move);callApi($b,'stock',$move,409);
$s=callApi($b,'state');check($s['pharmacy'][0]['quantity']==2&&count($s['movements'])===1,'Stock issue and movement history persisted atomically');
check(count($s['encounters'])===1&&count($s['laboratory'])===1&&$s['billing'][0]['amount']==='1200.50','Visit, lab result and invoice persisted');
$pharm="pharm-$suffix@example.test";
callApi($b,'staff',['hospital_id'=>$branch,'name'=>'Pharmacist','email'=>$pharm,'role'=>'Pharmacist','password'=>$pw]);
$c=[];callApi($c,'session');callApi($c,'login',['email'=>$pharm,'password'=>$pw]);callApi($c,'session');
$limited=callApi($c,'state');check(isset($limited['pharmacy'])&&!isset($limited['patients'],$limited['staff']),'Pharmacist receives only permitted hospital records');
$clients=[];
foreach(['Doctor'=>$dr['id'],'Patient'=>$p['id']] as $role=>$profile){
 $login="$role-$suffix@example.test";
 callApi($b,'portalAccount',['hospital_id'=>$branch,'role'=>$role,'profile'=>$profile,'email'=>$login,'password'=>$pw]);
 $client=[];callApi($client,'session');callApi($client,'login',['portal'=>$role,'email'=>$login,'password'=>$pw]);callApi($client,'session');$clients[$role]=$client;
}
save($b,'patients',['name'=>'Other Patient','phone'=>'01600000000','dob'=>'2000-01-01','gender'=>'Female']);
$other=callApi($b,'state')['patients'][0]['id'];
save($b,'laboratory',[...$base,'patient'=>$other,'test'=>'Other result','status'=>'Completed','result'=>'Sample']);
save($b,'laboratory',[...$base,'test'=>'Pending result','status'=>'Processing']);
$patientState=callApi($clients['Patient'],'state');
check(count($patientState['patients'])===1&&count($patientState['laboratory'])===1,'Patient only receives own published lab results');
check(count(callApi($clients['Doctor'],'state')['patients'])===1,'Doctor sees assigned patient directory');
$activeVisit=callApi($clients['Doctor'],'state')['prescribing_visits'][0]['visit'];
$rx=[...$base,'visit'=>$activeVisit,'item'=>$med['id'],'quantity'=>1,'instructions'=>'Workflow test only'];
save($clients['Doctor'],'prescriptions',[...$rx,'patient'=>$other],403);
save($clients['Doctor'],'prescriptions',$rx);
$written=callApi($clients['Patient'],'state')['prescriptions'][0];
check($written['instructions']===$rx['instructions'],'Issued prescription appears in patient portal');
callApi($c,'dispense',['hospital_id'=>$branch,'id'=>$written['id']]);
callApi($c,'dispense',['hospital_id'=>$branch,'id'=>$written['id']],409);
check(callApi($c,'state')['pharmacy'][0]['quantity']==1&&callApi($clients['Patient'],'state')['prescriptions'][0]['status']==='Dispensed','Dispense updates patient record and stock exactly once');
callApi($clients['Patient'],'patientBook',['hospital_id'=>$branch,'doctor'=>$dr['id'],'patient'=>$other,'date'=>date('Y-m-d',strtotime('+1 day')),'time'=>'10:00','type'=>'Consultation']);
$booked=callApi($clients['Doctor'],'state')['appointments'][0];
check($booked['patient']==$p['id'],'Patient books a visit only for their linked profile');
callApi($clients['Doctor'],'consult',['hospital_id'=>$branch,'id'=>$booked['id'],'status'=>'In progress'],409);
callApi($clients['Patient'],'cancelBooking',['hospital_id'=>$branch,'id'=>$booked['id']]);
save($clients['Doctor'],'prescriptions',[...$rx,'visit'=>'appointment-'.$booked['id']],403);
$appointment=array_values(array_filter(callApi($clients['Doctor'],'state')['appointments'],fn($r)=>$r['status']==='Scheduled'))[0];
$booked=$appointment;
callApi($clients['Doctor'],'consult',['hospital_id'=>$branch,'id'=>$booked['id'],'status'=>'In progress']);
$visitRx=[...$rx,'visit'=>'appointment-'.$booked['id']];
save($clients['Doctor'],'prescriptions',$visitRx);
$rxId=callApi($clients['Patient'],'state')['prescriptions'][0]['id'];
callApi($clients['Doctor'],'withdraw',['hospital_id'=>$branch,'id'=>$rxId]);
callApi($c,'dispense',['hospital_id'=>$branch,'id'=>$rxId],409);
check(callApi($clients['Patient'],'state')['prescriptions'][0]['status']==='Withdrawn','Withdrawn prescription cannot be dispensed');
callApi($clients['Doctor'],'consult',['hospital_id'=>$branch,'id'=>$booked['id'],'status'=>'Completed']);
$visits=callApi($clients['Patient'],'state')['appointments'];
check(count(array_filter($visits,fn($v)=>$v['id']===$booked['id']&&$v['status']==='Completed'))===1,'Doctor consultation progress appears in patient portal');
save($clients['Doctor'],'prescriptions',$visitRx,403);
$admitted=array_values(array_filter(callApi($b,'state')['admissions'],fn($v)=>$v['status']==='Admitted'))[0];
save($b,'admissions',[...$admitted,'status'=>'Discharged']);
save($clients['Doctor'],'prescriptions',$rx,403);
save($b,'doctors',['name'=>'Second Doctor','department'=>'Cardiology','phone'=>'01800000099']);
$secondDoctor=callApi($b,'state')['doctors'][0]['id'];
save($b,'appointments',[...$ap,'doctor'=>$secondDoctor,'time'=>'15:30','status'=>'In progress']);
$foreignVisit=callApi($b,'state')['appointments'][0]['id'];
save($clients['Doctor'],'prescriptions',[...$rx,'visit'=>'appointment-'.$foreignVisit],403);
check(callApi($clients['Doctor'],'state')['prescribing_visits']===[],'Completed, cancelled, discharged and another doctor’s visits cannot authorize a prescription');
save($c,'patients',[],403);$members=callApi($b,'state')['staff'];$id=array_values(array_filter($members,fn($r)=>$r['email']===$pharm))[0]['id'];
callApi($b,'staffStatus',['hospital_id'=>$branch,'id'=>$id,'active'=>false]);callApi($c,'state',null,401);
callApi($b,'logout',[]);callApi($b,'state',null,401);check(true,'Account deactivation and logout revoke access');
