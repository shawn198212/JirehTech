<?php
require __DIR__.'/owner-lib.php';
requireOwner();
header('Content-Type: application/json');
if ($_SERVER['REQUEST_METHOD']!=='POST') stopPortal(405,'POST required');
$raw=file_get_contents('php://input',false,null,0,150001);
if (strlen($raw)>150000) stopPortal(413,'Too large');
$d=json_decode($raw,true,12);
if (!is_array($d)||!is_string($d['customer_name']??null)||!trim($d['customer_name'])||empty($d['items'])||!is_array($d['items'])) exit(json_encode(['ok'=>false,'message'=>'Enter a customer name and at least one line item.']));
foreach($d['items'] as $line){
    if(!is_array($line)||!is_numeric($line['quantity']??null)||$line['quantity']<=0||!is_numeric($line['unit_price']??null)||$line['unit_price']<0) exit(json_encode(['ok'=>false,'message'=>'Check quantities and unit prices.']));
}
$d['number']=(($d['type']??'')==='invoice'?'INV':'QT').'-'.date('Ymd').'-'.strtoupper(bin2hex(random_bytes(4)));
writeData('doc-'.bin2hex(random_bytes(16)).'.json',$d);
echo json_encode(['ok'=>true,'quotation_no'=>$d['number']]);