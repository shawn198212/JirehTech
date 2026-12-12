<?php
require __DIR__.'/owner-lib.php';
header('Content-Type: application/json; charset=utf-8');
echo json_encode(publicCopy(),JSON_HEX_TAG|JSON_THROW_ON_ERROR);
