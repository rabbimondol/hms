<?php
require dirname(__DIR__).'/src/bootstrap.php';
if (PHP_SAPI !== 'cli') exit(1);
require __DIR__.'/demo-portals.php';
$db=connectDb();
$db->exec(file_get_contents($root.'/database/schema.sql'));
if(!query("SHOW COLUMNS FROM hospitals LIKE 'capacity'")->fetch())$db->exec('ALTER TABLE hospitals ADD capacity SMALLINT UNSIGNED NOT NULL DEFAULT 24');
if(query('SELECT id FROM users LIMIT 1')->fetch()) {seedPortalDemos();echo "Already initialized.\n";exit;}
$pass=setting('admin_password');
if(strlen($pass)<12 || strlen($pass)>72){fwrite(STDERR,"Set HMS_ADMIN_PASSWORD to 12–72 bytes.\n");exit(1);}
$db->beginTransaction();
try {
 query('INSERT INTO hospitals(name,city) VALUES(?,?)',['Carewell Medical Center','Dhaka']);
 $hid=(int)$db->lastInsertId();
 newUser($hid,'Alex Morgan',setting('admin_email','admin@carewell.local'),$pass,'Super Admin');
 if(setting('demo')==='1'){
    $maps=[];
    foreach(json_decode(file_get_contents($root.'/src/demo.json'),true) as $kind=>$rows){
      foreach($rows as $i=>$row){
        foreach(['patient','doctor'] as $f) if(isset($row[$f])) $row[$f]=$maps[$f.'s'][$row[$f]];
        if(isset($row['date']))$row['date']=date('Y-m-d');
        $row['hospital_id']=$hid;
        $fields=implode('`,`',array_keys($row));$marks=implode(',',array_fill(0,count($row),'?'));
        query("INSERT INTO `$kind` (`$fields`) VALUES ($marks)",array_values($row));$maps[$kind][$i+1]=(int)$db->lastInsertId();
      }
    }
 }
 $db->commit(); seedPortalDemos(); echo "Carewell initialized.\n";
} catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
