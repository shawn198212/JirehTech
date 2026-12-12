<?php
declare(strict_types=1);
ini_set('display_errors','0');
date_default_timezone_set('Asia/Kuala_Lumpur');
header('Cache-Control: private, no-store');
header('X-Robots-Tag: noindex, nofollow');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');
header('X-Frame-Options: DENY');
header("Content-Security-Policy: default-src 'self'; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; font-src 'self' https://fonts.gstatic.com; object-src 'none'; base-uri 'none'; frame-ancestors 'none'; form-action 'self'");
function stopPortal(int $status, string $msg): never {
    http_response_code($status);
    header('Content-Type: text/plain; charset=utf-8');
    exit($msg);
}
if (empty($_SERVER['HTTPS']) || $_SERVER['HTTPS']==='off') stopPortal(403,'Use HTTPS to access this page.');
function vault(): string {
    static $dir;
    if ($dir) return $dir;
    $root = realpath($_SERVER['DOCUMENT_ROOT'] ?? '');
    if (!$root || $root === '/') stopPortal(503,'Private storage is unavailable.');
    $parent = dirname($root);
    if (preg_match('~^(.+)/public_html(?:/|$)~',$root,$m)) $parent=$m[1];
    $dir=$parent.'/.jireh-owner-v1';
    umask(0077);
    if ((!is_dir($dir) && !@mkdir($dir,0700) && !is_dir($dir)) || realpath($dir)!==$dir || !is_writable($dir) || str_starts_with($dir,$root.'/')) stopPortal(503,'Private storage is unavailable.');
    return $dir;
}
function writeData(string $file,array $data): void {
    $tmp=vault().'/'.bin2hex(random_bytes(16)).'.tmp';
    $json=json_encode($data, JSON_THROW_ON_ERROR);
    if (file_put_contents($tmp,$json)!==strlen($json) || !rename($tmp,vault().'/'.$file)) stopPortal(503,'Could not save changes.');
}
function readData(string $file): array {
    $path=vault().'/'.$file;
    return is_file($path) ? json_decode(file_get_contents($path),true,32,JSON_THROW_ON_ERROR) : [];
}
function publicCopy(): array {
    return array_intersect_key(readData('homepage.json'),array_flip(['title','subtitle','intro','promo','detail']));
}
function startOwner(): void {
    ini_set('session.use_strict_mode','1');
    ini_set('session.use_only_cookies','1');
    session_name('__Host-JirehOwner');
    session_set_cookie_params(['path'=>'/','secure'=>true,'httponly'=>true,'samesite'=>'Strict']);
    session_start();
    if (time() >= ($_SESSION['idle']??0) || time() >= ($_SESSION['expires']??0)) unset($_SESSION['owner']);
    if (!empty($_SESSION['owner'])) {
        $account=readData('account.json');
        if (!isset($account['version']) || $account['version']!==$_SESSION['owner']) unset($_SESSION['owner']);
        else $_SESSION['idle']=time()+1800;
    }
    $_SESSION['csrf']??=bin2hex(random_bytes(32));
    if ($_SERVER['REQUEST_METHOD']==='POST') {
        $token=$_SERVER['HTTP_X_CSRF_TOKEN']??$_POST['csrf']??'';
        if (!is_string($token) || !hash_equals($_SESSION['csrf'],$token)) stopPortal(403,'Refresh the page and try again.');
    }
}
function requireOwner(): void {
    startOwner();
    if (empty($_SESSION['owner'])) {
        if ($_SERVER['REQUEST_METHOD']==='GET') { header('Location: /personal/'); exit; }
        stopPortal(403,'Please sign in again.');
    }
}
function h($v): string {return htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
function postText(string $key,int $limit): string {
    $value=$_POST[$key]??'';
    if (!is_string($value) || strlen($value)>$limit) stopPortal(422,'Check the length of your entry.');
    return trim($value);
}
function sendOwnerCode(): string {
    $lock=fopen(vault().'/rate.lock','c');
    if (!$lock || !flock($lock,LOCK_EX)) stopPortal(503,'Please try later.');
    $now=time();
    $times=array_values(array_filter(readData('rate.json'),fn($t)=>$t>$now-3600));
    if (count($times)>=8 || (end($times)?:0)>$now-60) return 'Please wait before requesting another code. Limit of eight per hour.';
    $times[]=$now;
    writeData('rate.json',$times);
    fclose($lock);
    $code=(string)random_int(10000000,99999999);
    if (!function_exists('mail') || !@mail('shan@jireh-tech.my','Jireh-Tech owner sign-in code',"Your code is $code. Enter it in the same browser within 10 minutes. Never share this code. If you did not request it, ignore this email.","From: Jireh-Tech <website@jireh-tech.my>")) return 'Email could not be sent. Please check hosting mail delivery.';
    $_SESSION['challenge']=['hash'=>hash('sha256',$code),'until'=>$now+600,'left'=>5];
    return 'Check your business inbox. Enter the eight-digit code here within 10 minutes.';
}
function verifyOwnerCode(string $value,string $password): bool {
    $challenge=$_SESSION['challenge']??[];
    if (($challenge['until']??0)<=time() || ($challenge['left']??0)<1) {unset($_SESSION['challenge']);return false;}
    $_SESSION['challenge']['left']--;
    if (!hash_equals($challenge['hash'],hash('sha256',$value))) {
        if ($_SESSION['challenge']['left']===0) unset($_SESSION['challenge']);
        return false;
    }
    $account=['hash'=>password_hash($password,PASSWORD_DEFAULT),'version'=>bin2hex(random_bytes(16))];
    writeData('account.json',$account);
    return openOwner($account);
}
function openOwner(array $account): bool {
    if (!session_regenerate_id(true)) stopPortal(503,'Sign-in failed.');
    $_SESSION=['owner'=>$account['version'],'idle'=>time()+1800,'expires'=>time()+28800,'csrf'=>bin2hex(random_bytes(32))];
    return true;
}

function loginOwner(string $username,string $password): bool {
    $lock=fopen(vault().'/login.lock','c');
    if (!$lock || !flock($lock,LOCK_EX)) stopPortal(503,'Try later.');
    $times=array_values(array_filter(readData('failures.json'),fn($t)=>$t>time()-600));
    if (count($times)>=10) return false;
    $account=readData('account.json');
    if ($username==='shan' && isset($account['hash']) && password_verify($password,$account['hash'])) {
        writeData('failures.json',[]);
        return openOwner($account);
    }
    $times[]=time();
    writeData('failures.json',$times);
    return false;
}
