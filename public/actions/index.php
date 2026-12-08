<?php
declare(strict_types=1);
header('X-Mavambo-Public-Root: 1');
$root=realpath(dirname(__DIR__,2));
$name=(string)($_GET['file']??'');
if($root===false||!preg_match('/^[A-Za-z0-9_-]+\.php$/D',$name)){http_response_code(404);exit;}
$actionRoot=realpath($root.'/actions');
$action=realpath($root.'/actions/'.$name);
if($actionRoot===false||$action===false||!str_starts_with($action,$actionRoot.DIRECTORY_SEPARATOR)||!is_file($action)){http_response_code(404);exit;}
require $action;
