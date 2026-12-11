<?php
declare(strict_types=1);
date_default_timezone_set('Africa/Harare');
$config=require (is_file(__DIR__.'/config.php')?__DIR__.'/config.php':__DIR__.'/config.example.php');
$origin=rtrim(getenv('MYA_ORIGIN')?:$config['origin'],'/');
// The permanent domain is public; previews retain their indexing block.

$private=getenv('MYA_DATA_DIR')?:dirname(__DIR__,2).'/.mya-private';
if(!is_dir($private)&&!mkdir($private,0700,true)&&!is_dir($private))throw new RuntimeException('Private storage unavailable.');
$db=new PDO('sqlite:'.$private.'/mya.sqlite',null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_TIMEOUT=>10]);
$db->exec('PRAGMA busy_timeout=10000; PRAGMA foreign_keys=ON;');
$data=json_decode(file_get_contents(__DIR__.'/data.json'),true,512,JSON_THROW_ON_ERROR);
if((int)$db->query('PRAGMA user_version')->fetchColumn()===0){$db->exec('PRAGMA journal_mode=WAL');$db->beginTransaction();try{$db->exec(<<<'SQL'
CREATE TABLE settings(key TEXT PRIMARY KEY,value TEXT NOT NULL);
CREATE TABLE applications(id TEXT PRIMARY KEY,name TEXT NOT NULL,phone TEXT NOT NULL,email TEXT NOT NULL,course TEXT NOT NULL,programme TEXT NOT NULL,intake TEXT NOT NULL,education TEXT NOT NULL,message TEXT NOT NULL,source TEXT NOT NULL DEFAULT 'Direct',status TEXT NOT NULL DEFAULT 'New',created_at TEXT NOT NULL);
CREATE INDEX applications_date ON applications(created_at);
CREATE TABLE reviews(id TEXT PRIMARY KEY,name TEXT NOT NULL,course TEXT NOT NULL,rating INTEGER NOT NULL,message TEXT NOT NULL,status TEXT NOT NULL DEFAULT 'Pending',created_at TEXT NOT NULL);
CREATE TABLE payments(id TEXT PRIMARY KEY,application_id TEXT NOT NULL,name TEXT NOT NULL,amount INTEGER NOT NULL,reference TEXT NOT NULL,method TEXT NOT NULL,status TEXT NOT NULL DEFAULT 'Unverified',created_at TEXT NOT NULL);
CREATE TABLE invoices(id TEXT PRIMARY KEY,application_id TEXT NOT NULL,amount INTEGER NOT NULL,description TEXT NOT NULL,status TEXT NOT NULL DEFAULT 'Unpaid',poll_url TEXT,created_at TEXT NOT NULL);
CREATE TABLE posts(id TEXT PRIMARY KEY,slug TEXT UNIQUE NOT NULL,type TEXT NOT NULL,title TEXT NOT NULL,summary TEXT NOT NULL,body TEXT NOT NULL,status TEXT NOT NULL,event_date TEXT,created_at TEXT NOT NULL,updated_at TEXT NOT NULL);
CREATE TABLE analytics(id INTEGER PRIMARY KEY AUTOINCREMENT,day TEXT NOT NULL,event TEXT NOT NULL,path TEXT NOT NULL,source TEXT NOT NULL);
CREATE INDEX analytics_day ON analytics(day,event);
CREATE TABLE audit_log(id INTEGER PRIMARY KEY AUTOINCREMENT,actor TEXT NOT NULL,action TEXT NOT NULL,target TEXT NOT NULL,created_at TEXT NOT NULL);
CREATE TABLE users(id TEXT PRIMARY KEY,email TEXT UNIQUE NOT NULL,password_hash TEXT NOT NULL,role TEXT NOT NULL DEFAULT 'staff',active INTEGER NOT NULL DEFAULT 1,created_at TEXT NOT NULL);
CREATE TABLE rate_limits(key TEXT PRIMARY KEY,count INTEGER NOT NULL,expires_at INTEGER NOT NULL);
CREATE TABLE media(id TEXT PRIMARY KEY,title TEXT NOT NULL,alt TEXT NOT NULL,category TEXT NOT NULL,filename TEXT NOT NULL,mime TEXT NOT NULL,status TEXT NOT NULL DEFAULT 'Published',created_at TEXT NOT NULL);
SQL);$q=$db->prepare('INSERT INTO settings(key,value) VALUES(?,?)');foreach($data['defaults'] as $key=>$value)$q->execute([$key,$value]);$q=$db->prepare('INSERT INTO posts VALUES(?,?,?,?,?,?,?,?,?,?)');foreach($data['posts'] as $i=>$p)$q->execute(['starter-'.$i,$p['slug'],$p['type'],$p['title'],$p['summary'],$p['body'],'Published',null,'2026-12-10T00:00:00Z','2026-12-10T00:00:00Z']);$db->exec('PRAGMA user_version=1');$db->commit();}catch(Throwable $e){$db->rollBack();throw $e;}}
// Append-only schema upgrade. Existing admissions and staff records are preserved.
if((int)$db->query('PRAGMA user_version')->fetchColumn()<2){$db->exec('BEGIN IMMEDIATE');try{$db->exec("CREATE TABLE IF NOT EXISTS fee_proofs(id TEXT PRIMARY KEY,application_id TEXT NOT NULL UNIQUE REFERENCES applications(id),filename TEXT NOT NULL,mime TEXT NOT NULL,size_bytes INTEGER NOT NULL,reference TEXT NOT NULL DEFAULT '',amount INTEGER,method TEXT NOT NULL DEFAULT 'Other',status TEXT NOT NULL DEFAULT 'Pending',created_at TEXT NOT NULL); CREATE TABLE IF NOT EXISTS submission_keys(key TEXT PRIMARY KEY,application_id TEXT NOT NULL REFERENCES applications(id),created_at TEXT NOT NULL); PRAGMA user_version=2;");$db->exec('COMMIT');}catch(Throwable $e){$db->exec('ROLLBACK');throw $e;}}
// Import the supplied learner feedback once; staff can approve or reject it normally.
if((int)$db->query('PRAGMA user_version')->fetchColumn()<3){$db->exec('BEGIN IMMEDIATE');try{$q=$db->prepare("INSERT OR IGNORE INTO reviews(id,name,course,rating,message,status,created_at) VALUES(?,?,?,0,?,'Approved',?)");foreach(json_decode(file_get_contents(__DIR__.'/supplied-testimonials.json'),true,512,JSON_THROW_ON_ERROR) as $r)$q->execute([$r['id'],$r['name'],$r['course'],$r['message'],'2026-12-10T12:00:00Z']);$db->exec('PRAGMA user_version=3');$db->exec('COMMIT');}catch(Throwable $e){$db->exec('ROLLBACK');throw $e;}}
// Publish the supplied enrolment facts and fee guide once; preserve staff edits.
$q=$db->prepare('INSERT OR IGNORE INTO posts VALUES(?,?,?,?,?,?,?,?,?,?)');
foreach($data['posts'] as $i=>$post)$q->execute(['school-info-'.$i,$post['slug'],$post['type'],$post['title'],$post['summary'],$post['body'],'Published',null,'2026-12-11T00:00:00Z','2026-12-11T00:00:00Z']);
$settings=array_replace($data['defaults'],array_column($db->query('SELECT key,value FROM settings')->fetchAll(),'value','key'));
$secure=$origin!=='http://127.0.0.1:8181'&&str_starts_with($origin,'https://');
session_name('MYA_STAFF_SESSION');session_set_cookie_params(['lifetime'=>0,'path'=>'/','secure'=>$secure,'httponly'=>true,'samesite'=>'Lax']);ini_set('session.use_strict_mode','1');session_start();
if(empty($_SESSION['csrf']))$_SESSION['csrf']=bin2hex(random_bytes(32));
if(!empty($_SESSION['last_seen'])&&time()-$_SESSION['last_seen']>7200){unset($_SESSION['user_id']);session_regenerate_id(true);}$_SESSION['last_seen']=time();
header('X-Content-Type-Options: nosniff');header('Referrer-Policy: strict-origin-when-cross-origin');header('Cache-Control: no-store');if($config['temporary']||preg_match('~^/(?:staff(?:/|$)|api(?:/|$)|apply(?:/|$)|payments(?:/|$))~',parse_url($_SERVER['REQUEST_URI']??'/',PHP_URL_PATH)))header('X-Robots-Tag: noindex, nofollow');
function e(mixed $v):string{return htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
function uid():string{return bin2hex(random_bytes(16));}
function now():string{return gmdate('Y-m-d\TH:i:s\Z');}
function rows(string $sql,array $args=[]):array{global $db;$q=$db->prepare($sql);$q->execute($args);return $q->fetchAll();}
function one(string $sql,array $args=[]):?array{return rows($sql,$args)[0]??null;}
function run(string $sql,array $args=[]):void{global $db;$q=$db->prepare($sql);$q->execute($args);}
function setting(string $key,string $fallback=''):string{global $settings;$value=(string)($settings[$key]??$fallback);if($key==='officeLocation'&&in_array(trim($value),['','Harare, Zimbabwe'],true))return 'Online school · Zimbabwe';return $value;}
function staff():?array{if(empty($_SESSION['user_id']))return null;return one('SELECT id,email,role,active FROM users WHERE id=? AND active=1',[$_SESSION['user_id']]);}
function require_staff(bool $owner=false):array{$user=staff();if(!$user||($owner&&$user['role']!=='admin'))respond(['error'=>'Authorised staff access required.'],403);return $user;}
function respond(array $data,int $status=200):never{http_response_code($status);header('Content-Type: application/json;charset=utf-8');echo json_encode($data,JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR);exit;}
function audit(string $action,string $target=''):void{$u=staff();run('INSERT INTO audit_log(actor,action,target,created_at) VALUES(?,?,?,?)',[$u['email']??'Owner setup',$action,$target,now()]);}
function throttle(string $scope,int $max=30):void{global $config;$bucket=(int)floor(time()/3600);$key=hash_hmac('sha256',($_SERVER['REMOTE_ADDR']??'local').$scope.$bucket,$config['rate_secret']);run('INSERT INTO rate_limits(key,count,expires_at) VALUES(?,1,?) ON CONFLICT(key) DO UPDATE SET count=count+1',[$key,time()+7200]);if((int)one('SELECT count FROM rate_limits WHERE key=?',[$key])['count']>$max)respond(['error'=>'Too many attempts. Please try again later.'],429);if(random_int(1,50)===1)run('DELETE FROM rate_limits WHERE expires_at<?',[time()]);}
function write_input(int $limit=25000,bool $allowMultipart=false):array{global $origin;$requestOrigin=$_SERVER['HTTP_ORIGIN']??'';if($requestOrigin!==$origin)respond(['error'=>'Invalid request origin.'],403);if(!hash_equals($_SESSION['csrf'],$_SERVER['HTTP_X_CSRF_TOKEN']??''))respond(['error'=>'Your session expired. Refresh the page and try again.'],403);if((int)($_SERVER['CONTENT_LENGTH']??0)>$limit)respond(['error'=>'Submission too large.'],413);$multipart=str_starts_with(strtolower($_SERVER['CONTENT_TYPE']??''),'multipart/form-data');$d=$allowMultipart&&$multipart?$_POST:json_decode(file_get_contents('php://input'),true);if(!is_array($d))respond(['error'=>'Invalid submission.'],400);return $d;}
function text(array $d,string $key,int $min=0,int $max=2000):string{$v=trim((string)($d[$key]??''));$n=mb_strlen($v);if($n<$min||$n>$max)throw new InvalidArgumentException('Check '.$key.'.');return $v;}
function choice(array $d,string $key,array $values):string{$v=(string)($d[$key]??'');if(!in_array($v,$values,true))throw new InvalidArgumentException('Check '.$key.'.');return $v;}
function course_name(string $slug):string{global $data;foreach($data['courses'] as $c)if($c['slug']===$slug)return $c['name'];if(preg_match('/^hexco-(\d+)$/',$slug,$m)&&isset($data['hexco'][(int)$m[1]]))return implode(' · ',array_slice($data['hexco'][(int)$m[1]],0,2));return $slug;}
function published_posts():array{return rows("SELECT * FROM posts WHERE status='Published' ORDER BY updated_at DESC");}
function icon(string $name,int $size=18):string{$p=match($name){'menu'=>'<path d="M4 6h16M4 12h16M4 18h16"/>','close'=>'<path d="m6 6 12 12M18 6 6 18"/>','home'=>'<path d="m3 10 9-7 9 7v10H3Z M9 20v-8h6v8"/>','phone'=>'<path d="M7 3H4c-1 0-1 2-1 3 1 8 7 14 15 15 2 0 3-1 3-2v-3l-5-2-2 2c-3-1-5-3-6-6l2-2Z"/>','whatsapp'=>'<path d="M21 11.5A9 9 0 0 1 7 19l-4 1 1-4a9 9 0 1 1 17-4.5Z M8 7c-2 3 2 7 5 8l2-2-3-2-1 1-2-2 1-1Z"/>','facebook'=>'<path d="M14 21v-8h3l.5-4H14V7c0-1 .4-2 2-2h2V2h-3c-3 0-5 2-5 5v2H7v4h3v8Z"/>','calendar'=>'<rect x="4" y="5" width="16" height="16" rx="2"/><path d="M8 2v6M16 2v6M4 11h16"/>','news'=>'<rect x="4" y="3" width="16" height="18" rx="2"/><path d="M8 7h8M8 11h8M8 15h8"/>','bell'=>'<path d="M5 17h14l-2-4V9a5 5 0 0 0-10 0v4ZM10 21h4"/>','instagram'=>'<rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.5" cy="6.5" r=".5"/>','youtube'=>'<rect x="2" y="5" width="20" height="14" rx="4"/><path d="m10 9 5 3-5 3Z"/>',default=>'<rect x="4" y="4" width="16" height="16" rx="3"/><path d="M8 9h8M8 14h5"/>'};return '<svg width="'.$size.'" height="'.$size.'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.$p.'</svg>';}
