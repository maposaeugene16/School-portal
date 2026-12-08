<?php
declare(strict_types=1);
require_once __DIR__.'/../includes/bootstrap.php';
require_once __DIR__.'/../includes/auth.php';
require_once __DIR__.'/../includes/school_census.php';
$user=current_user();
if(!$user||!in_array($user['role'],['Administrator','Head'],true)){http_response_code(403);exit('Access denied.');}
$input=(string)($_GET['census_date']??'');$date=DateTimeImmutable::createFromFormat('!Y-m-d',$input);$dateErrors=DateTimeImmutable::getLastErrors();
if(!$date||$date->format('Y-m-d')!==$input||(int)$date->format('Y')<2000||(int)$date->format('Y')>2100||($dateErrors&&($dateErrors['warning_count']||$dateErrors['error_count']))){http_response_code(400);exit('Choose a valid census date.');}
$snapshot=school_census_snapshot(db(),$date);
audit_log('school.census_summary_exported','school_profile',1,['census_date'=>$snapshot['census_date'],'learner_total'=>$snapshot['learner_total']]);
$csvCell=static function(mixed $value):string{$value=(string)$value;return preg_match('/^[\s]*[=+@-]/u',$value)?"'".$value:$value;};
header('Content-Type: text/csv; charset=utf-8');header('Content-Disposition: attachment; filename="school-census-summary-'.$date->format('Y-m-d').'.csv"');header('X-Content-Type-Options: nosniff');header('Cache-Control: no-store, private');
$out=fopen('php://output','wb');fwrite($out,"\xEF\xBB\xBF");
fputcsv($out,['School census preparation summary','Not an official ED 46 submission']);
fputcsv($out,['School',$csvCell($snapshot['school']['school_name']??'')]);fputcsv($out,['School code',$csvCell($snapshot['school']['school_code']??'')]);fputcsv($out,['School type',$csvCell($snapshot['school']['school_type']??'')]);fputcsv($out,['Province',$csvCell($snapshot['school']['province']??'')]);fputcsv($out,['District',$csvCell($snapshot['school']['district']??'')]);fputcsv($out,['Census date',$snapshot['census_date']]);fputcsv($out,['Supplemental aggregate date',$snapshot['saved_return']['census_date']??'Not recorded']);fputcsv($out,[]);
fputcsv($out,['Enrolment by form and sex','Female','Male','Total']);foreach($snapshot['forms'] as $form=>$counts)fputcsv($out,['Form '.$form,$counts['F'],$counts['M'],$counts['total']]);
fputcsv($out,['All forms',array_sum(array_column($snapshot['forms'],'F')),array_sum(array_column($snapshot['forms'],'M')),$snapshot['learner_total']]);fputcsv($out,[]);
fputcsv($out,['Age distribution by sex','Female','Male','Total']);foreach($snapshot['age_bands'] as $band=>$counts)fputcsv($out,[$band,$counts['F'],$counts['M'],$counts['total']]);fputcsv($out,[]);
fputcsv($out,['Additional reported aggregate counts','Category','Sex','Form','Count']);foreach($snapshot['supplemental_counts'] as $count)fputcsv($out,[$count['metric_domain'],$csvCell($count['category']),$count['sex']==='F'?'Female':($count['sex']==='M'?'Male':'All / not split'),(int)$count['form_level']===0?'All forms':'Form '.(int)$count['form_level'],(int)$count['metric_count']]);fputcsv($out,[]);
fputcsv($out,['Facilities and resilience','Indicator','Recorded value']);foreach(school_census_facility_catalog() as $code=>$definition){$response=$snapshot['facility_responses'][$code]??null;if(!$response)continue;$value=$definition['type']==='number'?(string)$response['numeric_value']:(string)$response['response_value'];fputcsv($out,['Facilities and resilience',$csvCell($definition['label']),$csvCell($value)]);}fputcsv($out,[]);
fputcsv($out,['Data quality','Count']);fputcsv($out,['Missing dates of birth',$snapshot['missing_dob']]);fputcsv($out,['DOB after census date',$snapshot['invalid_dob']]);fputcsv($out,['Overlapping enrolment records',$snapshot['overlapping_enrolments']]);fclose($out);exit;
