<?php
declare(strict_types=1);
require dirname(__DIR__).'/owner-lib.php';
startOwner();
function jump(string $to='./'): never {header('Location: '.$to,true,303);exit;}
function formKey(string $action): void {
    echo '<input type="hidden" name="action" value="'.h($action).'"><input type="hidden" name="csrf" value="'.h($_SESSION['csrf']).'">';
}
$action=postText('action',30);
$msg=$_SESSION['notice']??'';
unset($_SESSION['notice']);
if ($action==='logout') {
    $_SESSION=[];
    session_destroy();
    setcookie(session_name(),'', ['expires'=>1,'path'=>'/','secure'=>true,'httponly'=>true,'samesite'=>'Strict']);
    jump();
}
$owner=!empty($_SESSION['owner']);
if (!$owner && $action==='login') {
    if (loginOwner(postText('username',60),(string)($_POST['password']??''))) jump();
    $msg='Sign-in failed. Check your details or wait ten minutes after repeated attempts.';
}
if (!$owner && $action==='request') {
    $msg=postText('username',60)==='shan' ? sendOwnerCode() : 'Check your username.';
}
if (!$owner && $action==='setup') {
    $pw=$_POST['password']??'';
    if (!is_string($pw)||strlen($pw)<12||strlen($pw)>72||$pw!==($_POST['repeat']??null)) $msg='Enter matching passwords of 12 to 72 bytes.';
    elseif (verifyOwnerCode(postText('code',12),$pw)) jump();
    else $msg='Invalid or expired code. Request a new one if needed.';
}
if (!$owner && (isset($_GET['photo'])||isset($_GET['document']))) stopPortal(403,'Sign in first.');
$types=['jpg'=>'image/jpeg','png'=>'image/png','webp'=>'image/webp'];
if ($owner && isset($_GET['photo'])) {
    $id=(string)$_GET['photo'];
    if (!preg_match('/^[a-f0-9]{32}\.(jpg|png|webp)$/D',$id,$match)||!is_file(vault().'/'.$id)) stopPortal(404,'Photo unavailable.');
    header('Content-Type: '.$types[$match[1]]);
    header('Content-Disposition: inline; filename="'.$id.'"');
    header('Cross-Origin-Resource-Policy: same-origin');
    $path=vault().'/'.$id;
    session_write_close();
    readfile($path);exit;
}
if ($owner && $action==='upload') {
    $files=$_FILES['photos']??[];
    $ok=0;$skipped=0;
    foreach (($files['tmp_name']??[]) as $i=>$tmp) {
        if (!is_string($tmp)||$files['error'][$i]!==UPLOAD_ERR_OK||!is_uploaded_file($tmp)||filesize($tmp)>10485760) {$skipped++;continue;}
        $info=@getimagesize($tmp);
        $ext=array_search($info['mime']??'',$types,true);
        if (!$ext || $info[0]*$info[1]>50000000 || (new finfo(FILEINFO_MIME_TYPE))->file($tmp)!==$info['mime']) {$skipped++;continue;}
        $dest=vault().'/'.bin2hex(random_bytes(16)).'.'.$ext;
        if (move_uploaded_file($tmp,$dest)) {chmod($dest,0600);$ok++;} else $skipped++;
    }
    $_SESSION['notice']="$ok uploaded. $skipped skipped. Check file format and size if a photo is missing.";
    jump();
}
if ($owner && $action==='publish') {
    $values=[];
    foreach (['title'=>80,'subtitle'=>80,'intro'=>450,'promo'=>100,'detail'=>400] as $key=>$max) $values[$key]=postText($key,$max);
    writeData('homepage.json',$values);
    $_SESSION['notice']='Homepage changes published.';
    jump('?view=website');
}
$view=$_GET['view']??'photos';
if ($owner && isset($_GET['document'])) {
    $doc=(string)$_GET['document'];
    if (!preg_match('/^[a-f0-9]{32}$/D',$doc)) stopPortal(404,'Invalid document.');
    $saved=readData('doc-'.$doc.'.json');
    if (!$saved) stopPortal(404,'Document unavailable.');
    $view='document';
}
$welcome=!$owner && !readData('account.json');
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Personal | Jireh-Tech</title><link rel="stylesheet" href="personal.css"><link rel="icon" href="../Logo.jpeg"></head>
<body><header><a href="../"><img alt="" src="../Logo.jpeg">Jireh-Tech</a>
<?php if ($owner): ?><form method="post"><?php formKey('logout') ?><button>Sign out</button></form><?php else: ?><a href="../">Back to site</a><?php endif ?></header>
<main class="<?= $owner?'desk':'entry' ?>">
<?php if ($owner): ?>
<nav><a href="./">Photos</a><a href="?view=website">Website</a><a href="?view=documents">Documents</a></nav>
<?php endif ?>
<?php if ($msg): ?><p class="notice" role="status"><?=h($msg)?></p><?php endif ?>
<?php if (!$owner): ?>
<small>JIREH-TECH · PERSONAL</small><h1><?= $welcome?'Set up your login':'Owner sign-in' ?></h1>
<?php if (!$welcome): ?>
<form method="post"><?php formKey('login') ?>
<label>Username<input name="username" autocomplete="username" required></label>
<label>Password<input type="password" name="password" autocomplete="current-password" required></label>
<button>Sign in</button></form>
<?php endif ?>
<?php if (isset($_SESSION['challenge'])): ?>
<form method="post"><?php formKey('setup') ?>
<label>Email code<input name="code" inputmode="numeric" pattern="[0-9]{8}" autocomplete="one-time-code" required></label>
<label>New password · at least 12 characters<input type="password" name="password" autocomplete="new-password" minlength="12" maxlength="72" required></label>
<label>Confirm password<input type="password" name="repeat" autocomplete="new-password" minlength="12" maxlength="72" required></label>
<button>Save password and sign in</button></form>
<?php endif ?>
<details <?= $welcome && !isset($_SESSION['challenge'])?'open':'' ?>><summary><?= $welcome?'Verify your email':'Reset password' ?></summary>
<p>Enter your username to receive a one-time code at the registered business address.</p>
<form method="post"><?php formKey('request') ?><label>Username<input name="username" autocomplete="username" required></label><button>Send email code</button></form></details>
<?php elseif ($view==='photos'): ?>
<small>PERSONAL · SHAN</small><h1>Private photos</h1>
<form method="post" enctype="multipart/form-data"><?php formKey('upload') ?>
<label>Select one or more photos<input type="file" name="photos[]" accept="image/jpeg,image/png,image/webp" multiple required></label>
<p>JPG, PNG or WebP. Up to 10 MB each, subject to hosting limits. Tap a photo for the full image.</p>
<button>Upload photos</button></form>
<?php $photos=glob(vault().'/*.{jpg,png,webp}',GLOB_BRACE)?:[];usort($photos,fn($a,$b)=>filemtime($b)<=>filemtime($a)); ?>
<h2>Gallery (<?=count($photos)?>)</h2><div class="grid">
<?php foreach($photos as $photo): $url='?photo='.rawurlencode(basename($photo)); ?>
<a href="<?=h($url)?>" target="_blank" rel="noopener"><img loading="lazy" src="<?=h($url)?>" alt="Photo uploaded <?=date('d M Y H:i',filemtime($photo))?>"></a>
<?php endforeach ?></div>
<?php elseif ($view==='website'): $copy=publicCopy(); ?>
<h1>Homepage editor</h1><p>These fields are public. Clear a field to use the original text. Clear the promotion title to hide the offer.</p>
<form method="post"><?php formKey('publish') ?>
<?php foreach(['title'=>'Headline','subtitle'=>'Second line','intro'=>'Introduction','promo'=>'Promotion title','detail'=>'Promotion details'] as $key=>$label): ?>
<label><?=h($label)?><textarea name="<?=$key?>"><?=h($copy[$key]??'')?></textarea></label>
<?php endforeach ?><button>Publish to homepage</button> <a href="../" target="_blank">View website ↗</a></form>
<?php elseif ($view==='document'): ?>
<h1><?=h($saved['number'])?></h1><a href="../quotation.php?copy=<?=h($doc)?>">Open saved document to print or copy →</a>
<?php else: ?>
<h1>Quotations &amp; invoices</h1>
<a class="button" href="../quotation.php">New quotation</a> <a class="button" href="../quotation.php?type=invoice">New invoice</a>
<h2>Saved documents</h2>
<?php $docs=glob(vault().'/doc-*.json')?:[];usort($docs,fn($a,$b)=>filemtime($b)<=>filemtime($a));foreach($docs as $path): $item=readData(basename($path)); ?>
<p><a href="../quotation.php?copy=<?=substr(basename($path),4,32)?>"><?=h($item['number'].' · '.$item['customer_name'])?></a></p>
<?php endforeach;endif ?>
</main></body></html>