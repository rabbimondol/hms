<?php
declare(strict_types=1);
date_default_timezone_set('Asia/Dhaka');
$root = dirname(__DIR__);
$config = is_file("$root/config/local.php") ? require "$root/config/local.php" : [];
function setting(string $key, string $fallback = ''): string {
    global $config;
    $env = getenv("HMS_" . strtoupper($key));
    return $env !== false ? $env : ($config[$key] ?? $fallback);
}
function connectDb(bool $select = true): PDO {
    $name = setting('db_name','carewell');
    if (!preg_match('/^[a-zA-Z0-9_]+$/D',$name)) throw new RuntimeException('Invalid database name');
    $dsn = 'mysql:host='.setting('db_host','127.0.0.1').';port='.setting('db_port','3306').($select?';dbname='.$name:'').';charset=utf8mb4';
    return new PDO($dsn,setting('db_user','carewell'),setting('db_password'),[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false]);
}
function query(string $sql,array $args=[]): PDOStatement {
    global $db;
    $stmt=$db->prepare($sql); $stmt->execute($args); return $stmt;
}
function catalog(): array {
    static $catalog;
    return $catalog ??= json_decode(file_get_contents(__DIR__.'/catalog.json'),true,512,JSON_THROW_ON_ERROR);
}
function newUser(int $hospital,string $name,string $email,string $password,string $role): int {
    global $db;
    query('INSERT INTO users(hospital_id,name,email,password_hash,role) VALUES(?,?,?,?,?)',[$hospital,$name,strtolower($email),password_hash($password,PASSWORD_DEFAULT),$role]);
    return (int)$db->lastInsertId();
}

