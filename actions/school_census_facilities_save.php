<?php
declare(strict_types=1);
require_once __DIR__.'/../includes/bootstrap.php';
require_once __DIR__.'/../includes/auth.php';
require_once __DIR__.'/../includes/school_census.php';
$user=current_user();
if(!$user||!in_array($user['role'],['Administrator','Head'],true)){http_response_code(403);exit('Access denied.');}
if($_SERVER['REQUEST_METHOD']!=='POST'||!verify_csrf()){http_response_code(419);exit('This form has expired. Refresh the page and try again.');}
$dateInput=(string)($_POST['census_date']??'');$date=DateTimeImmutable::createFromFormat('!Y-m-d',$dateInput);$dateErrors=DateTimeImmutable::getLastErrors();
$validDate=$date&&$date->format('Y-m-d')===$dateInput&&(int)$date->format('Y')>=2000&&(int)$date->format('Y')<=2100&&(!$dateErrors||(!$dateErrors['warning_count']&&!$dateErrors['error_count']));
$submitted=$_POST['facility']??null;$catalog=school_census_facility_catalog();$values=[];$error=null;
if(!$validDate)$error='Choose a valid census date.';
elseif(!is_array($submitted))$error='Facility responses were not received.';
else foreach($catalog as $code=>$definition){
    $fieldValue=$submitted[$code]??'';
    if(!is_scalar($fieldValue)){$error='Choose one response for each facility indicator.';break;}
    $raw=trim((string)$fieldValue);
    if($raw===''){$values[$code]=['response'=>null,'number'=>null];continue;}
    if($definition['type']==='number'){$number=filter_var($raw,FILTER_VALIDATE_INT);if($number===false||$number<0||$number>999999){$error='Enter whole numbers from 0 to 999,999 for facility counts.';break;}$values[$code]=['response'=>null,'number'=>$number];}
    elseif(!in_array($raw,$definition['options'],true)){$error='Choose a valid response for each facility indicator.';break;}
    else $values[$code]=['response'=>$raw,'number'=>null];
}
if($error){$_SESSION['error']=$error;header('Location: ../?page=reports&view=census&census_date='.rawurlencode($dateInput?:date('Y-m-d')));exit;}
$pdo=db();$year=(int)$date->format('Y');
try{
    $pdo->beginTransaction();
    $returnUpsert=$pdo->prepare('INSERT INTO school_census_returns(census_year,census_date,created_by,updated_by) VALUES(:year,:date,:creator,:updater) ON DUPLICATE KEY UPDATE census_date=VALUES(census_date),updated_by=VALUES(updated_by)');
    $returnUpsert->execute(['year'=>$year,'date'=>$dateInput,'creator'=>$user['id'],'updater'=>$user['id']]);
    $returnStmt=$pdo->prepare('SELECT id FROM school_census_returns WHERE census_year=:year FOR UPDATE');$returnStmt->execute(['year'=>$year]);$returnId=(int)$returnStmt->fetchColumn();
    $save=$pdo->prepare('INSERT INTO school_census_facility_responses(census_return_id,indicator_code,response_value,numeric_value,updated_by) VALUES(:return_id,:code,:response,:number,:user) ON DUPLICATE KEY UPDATE response_value=VALUES(response_value),numeric_value=VALUES(numeric_value),updated_by=VALUES(updated_by)');
    $delete=$pdo->prepare('DELETE FROM school_census_facility_responses WHERE census_return_id=:return_id AND indicator_code=:code');
    $saved=0;
    foreach($values as $code=>$value){if($value['response']===null&&$value['number']===null){$delete->execute(['return_id'=>$returnId,'code'=>$code]);continue;}$save->execute(['return_id'=>$returnId,'code'=>$code,'response'=>$value['response'],'number'=>$value['number'],'user'=>$user['id']]);$saved++;}
    audit_log('school.census_facilities_saved','school_census_returns',$returnId,['census_year'=>$year,'indicators_recorded'=>$saved]);
    $pdo->commit();$_SESSION['notice']='School facilities and resilience indicators were saved.';
}catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();error_log('School census facility save failed: '.$e->getMessage());$_SESSION['error']='Facility indicators could not be saved. Check that database migration 023 has been imported.';}
header('Location: ../?page=reports&view=census&census_date='.rawurlencode($dateInput));exit;
