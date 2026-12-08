<?php
declare(strict_types=1);
require_once __DIR__.'/../includes/bootstrap.php';
require_once __DIR__.'/../includes/auth.php';
require_once __DIR__.'/../includes/school_census.php';
$user=current_user();
if(!$user||!in_array($user['role'],['Administrator','Head'],true)){http_response_code(403);exit('Access denied.');}
if($_SERVER['REQUEST_METHOD']!=='POST'||!verify_csrf()){http_response_code(419);exit('This form has expired. Refresh the page and try again.');}
$dateInput=(string)($_POST['census_date']??'');$date=DateTimeImmutable::createFromFormat('!Y-m-d',$dateInput);$dateErrors=DateTimeImmutable::getLastErrors();
$domain=(string)($_POST['metric_domain']??'');$category=trim((string)($_POST['category']??''));$sex=(string)($_POST['sex']??'All');$form=filter_var($_POST['form_level']??0,FILTER_VALIDATE_INT);$count=filter_var($_POST['metric_count']??null,FILTER_VALIDATE_INT);
$validDate=$date&&$date->format('Y-m-d')===$dateInput&&(int)$date->format('Y')>=2000&&(int)$date->format('Y')<=2100&&(!$dateErrors||(!$dateErrors['warning_count']&&!$dateErrors['error_count']));
$error=null;
if(!$validDate)$error='Choose a valid census date.';
elseif(!in_array($domain,school_census_metric_domains(),true))$error='Choose a valid census data group.';
elseif($category===''||strlen($category)>120||preg_match('/[\x00-\x1F\x7F]/',$category))$error='Enter a category label of at most 120 characters without line breaks.';
elseif(!in_array($sex,['F','M','All'],true))$error='Choose a valid sex breakdown.';
elseif($form===false||$form<0||$form>6)$error='Choose All forms or a valid Form 1–6.';
elseif($count===false||$count<0||$count>9999999)$error='Enter a whole-number count from 0 to 9,999,999.';
if($error){$_SESSION['error']=$error;header('Location: ../?page=reports&view=census&census_date='.rawurlencode($dateInput?:date('Y-m-d')));exit;}
$pdo=db();$year=(int)$date->format('Y');
try{
    $pdo->beginTransaction();
    $returnUpsert=$pdo->prepare('INSERT INTO school_census_returns(census_year,census_date,created_by,updated_by) VALUES(:year,:date,:creator,:updater) ON DUPLICATE KEY UPDATE census_date=VALUES(census_date),updated_by=VALUES(updated_by)');
    $returnUpsert->execute(['year'=>$year,'date'=>$dateInput,'creator'=>$user['id'],'updater'=>$user['id']]);
    $returnStmt=$pdo->prepare('SELECT id FROM school_census_returns WHERE census_year=:year FOR UPDATE');$returnStmt->execute(['year'=>$year]);$returnId=(int)$returnStmt->fetchColumn();
    $save=$pdo->prepare('INSERT INTO school_census_supplemental_counts(census_return_id,metric_domain,category,sex,form_level,metric_count,entered_by) VALUES(:return_id,:domain,:category,:sex,:form,:count,:user) ON DUPLICATE KEY UPDATE metric_count=VALUES(metric_count),entered_by=VALUES(entered_by)');
    $save->execute(['return_id'=>$returnId,'domain'=>$domain,'category'=>$category,'sex'=>$sex,'form'=>$form,'count'=>$count,'user'=>$user['id']]);
    $rowStmt=$pdo->prepare('SELECT id FROM school_census_supplemental_counts WHERE census_return_id=:return_id AND metric_domain=:domain AND category=:category AND sex=:sex AND form_level=:form');$rowStmt->execute(['return_id'=>$returnId,'domain'=>$domain,'category'=>$category,'sex'=>$sex,'form'=>$form]);$rowId=(int)$rowStmt->fetchColumn();
    audit_log('school.census_aggregate_saved','school_census_supplemental_counts',$rowId,['census_year'=>$year,'metric_domain'=>$domain]);
    $pdo->commit();$_SESSION['notice']='The annual aggregate count was saved.';
}catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();error_log('School census aggregate save failed: '.$e->getMessage());$_SESSION['error']='The aggregate could not be saved. Check that database migration 022 has been imported.';}
header('Location: ../?page=reports&view=census&census_date='.rawurlencode($dateInput));exit;
