<?php
declare(strict_types=1);
require_once __DIR__.'/../includes/bootstrap.php';
require_once __DIR__.'/../includes/auth.php';
$user=current_user();
if(!$user||!in_array($user['role'],['Administrator','Head'],true)){http_response_code(403);exit('Access denied.');}
if($_SERVER['REQUEST_METHOD']!=='POST'||!verify_csrf()){http_response_code(419);exit('This form has expired. Refresh the page and try again.');}
$id=filter_var($_POST['count_id']??null,FILTER_VALIDATE_INT);
if(!$id){http_response_code(400);exit('A valid count record is required.');}
$pdo=db();
try{
    $pdo->beginTransaction();
    $find=$pdo->prepare('SELECT c.census_date,c.census_year,d.metric_domain FROM school_census_supplemental_counts d JOIN school_census_returns c ON c.id=d.census_return_id WHERE d.id=:id FOR UPDATE');$find->execute(['id'=>$id]);$row=$find->fetch();
    if(!$row){$pdo->rollBack();$_SESSION['error']='The census count was not found.';header('Location: ../?page=reports&view=census');exit;}
    $delete=$pdo->prepare('DELETE FROM school_census_supplemental_counts WHERE id=:id');$delete->execute(['id'=>$id]);
    audit_log('school.census_aggregate_deleted','school_census_supplemental_counts',(int)$id,['census_year'=>(int)$row['census_year'],'metric_domain'=>$row['metric_domain']]);
    $pdo->commit();$_SESSION['notice']='The annual aggregate count was removed.';
    $redirectDate=$row['census_date'];
}catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();error_log('School census aggregate delete failed: '.$e->getMessage());$_SESSION['error']='The aggregate could not be removed.';$redirectDate=date('Y-m-d');}
header('Location: ../?page=reports&view=census&census_date='.rawurlencode($redirectDate));exit;
