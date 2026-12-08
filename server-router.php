<?php
declare(strict_types=1);

$root=realpath(__DIR__);
$webRoot=realpath(__DIR__.'/public');
$requestPath=parse_url((string)($_SERVER['REQUEST_URI']??'/'),PHP_URL_PATH);
if($root===false||$webRoot===false||!is_string($requestPath)){http_response_code(404);exit;}
$path=rawurldecode($requestPath);
if(str_contains($path,"\0")||str_contains($path,'\\')){http_response_code(404);exit;}
$path='/'.ltrim($path,'/');
$segments=explode('/',$path);
if(in_array('..',$segments,true)||in_array('.',$segments,true)){http_response_code(404);exit;}
header('X-Mavambo-Router: 1');
header('X-Mavambo-Public-Root: 1');

if($path==='/index.php'||$path==='/'){
    require $root.'/index.php';
    exit;
}

if(str_starts_with($path,'/assets/')){
    $asset=realpath($webRoot.$path);
    $allowedExtensions=['css','js','png','jpg','jpeg','svg','webp','ico','woff','woff2'];
    $extension=strtolower(pathinfo($path,PATHINFO_EXTENSION));
    if($asset!==false&&str_starts_with($asset,$root.DIRECTORY_SEPARATOR)&&is_file($asset)&&in_array($extension,$allowedExtensions,true))return false;
    http_response_code(404);exit;
}

if(preg_match('#^/actions/[A-Za-z0-9_-]+\.php$#D',$path)){
    $action=realpath($root.'/actions/'.basename($path));
    if($action!==false&&str_starts_with($action,$root.DIRECTORY_SEPARATOR.'actions'.DIRECTORY_SEPARATOR)&&is_file($action)){require $action;exit;}
}

http_response_code(404);
exit;
