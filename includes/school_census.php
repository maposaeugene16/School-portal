<?php
declare(strict_types=1);

function school_census_metric_domains(): array
{
    return ['OVC/BEAM learners','Functional difficulties','Teacher qualification and training','Non-formal education','National examination outcomes'];
}

function school_census_facility_catalog(): array
{
    $yesNo=['Yes','Partly','No','Not assessed'];
    return [
        'classrooms_total'=>['label'=>'Classrooms (total)','type'=>'number','unit'=>'rooms'],
        'classrooms_functional'=>['label'=>'Functional classrooms','type'=>'number','unit'=>'rooms'],
        'toilets_boys'=>['label'=>'Learner toilets · boys','type'=>'number','unit'=>'facilities'],
        'toilets_girls'=>['label'=>'Learner toilets · girls','type'=>'number','unit'=>'facilities'],
        'toilets_staff'=>['label'=>'Staff toilets','type'=>'number','unit'=>'facilities'],
        'water_source'=>['label'=>'Main water source','type'=>'choice','options'=>['Piped supply','Borehole','Protected well','Unprotected well','Surface water','Other']],
        'water_reliability'=>['label'=>'Reliable water access','type'=>'choice','options'=>['Reliable','Intermittent','No access','Not assessed']],
        'sanitation_type'=>['label'=>'Main sanitation type','type'=>'choice','options'=>['Flush toilets','Ventilated improved pit latrines','Pit latrines','Other','None']],
        'electricity_source'=>['label'=>'Main electricity source','type'=>'choice','options'=>['National grid','Solar','Generator','Other','No electricity']],
        'internet_connectivity'=>['label'=>'Functional internet connectivity','type'=>'choice','options'=>['Reliable','Intermittent','None','Not assessed']],
        'ict_devices'=>['label'=>'Functional ICT devices available to learners','type'=>'number','unit'=>'devices'],
        'digital_records'=>['label'=>'School records digitised','type'=>'choice','options'=>$yesNo],
        'disaster_risk_assessment'=>['label'=>'School disaster-risk assessment completed','type'=>'choice','options'=>$yesNo],
        'early_warning_system'=>['label'=>'Early-warning system in place','type'=>'choice','options'=>$yesNo],
        'climate_resilient_design'=>['label'=>'Facilities include climate-resilient design','type'=>'choice','options'=>$yesNo],
    ];
}

function school_census_snapshot(PDO $pdo, DateTimeImmutable $censusDate): array
{
    $day = $censusDate->format('Y-m-d');
    $profile = $pdo->query('SELECT school_name,school_code,school_type,province,district FROM school_profile WHERE id=1')->fetch() ?: [];
    $rosterStmt = $pdo->prepare("SELECT e.form_level,s.sex,s.date_of_birth
        FROM student_enrolments e JOIN students s ON s.id=e.student_id
        WHERE e.start_date<=:census_start AND (e.end_date IS NULL OR e.end_date>=:census_end)
          AND NOT EXISTS (
            SELECT 1 FROM student_enrolments newer WHERE newer.student_id=e.student_id
              AND newer.start_date<=:newer_start AND (newer.end_date IS NULL OR newer.end_date>=:newer_end)
              AND (newer.start_date>e.start_date OR (newer.start_date=e.start_date AND newer.id>e.id))
          ) ORDER BY e.form_level,s.sex");
    $rosterStmt->execute(['census_start'=>$day,'census_end'=>$day,'newer_start'=>$day,'newer_end'=>$day]);
    $forms=[];
    for($form=1;$form<=6;$form++)$forms[$form]=['F'=>0,'M'=>0,'total'=>0];
    $ageBands=['Under 10'=>['F'=>0,'M'=>0,'total'=>0],'10–14'=>['F'=>0,'M'=>0,'total'=>0],'15–19'=>['F'=>0,'M'=>0,'total'=>0],'20+'=>['F'=>0,'M'=>0,'total'=>0],'Unknown'=>['F'=>0,'M'=>0,'total'=>0],'DOB after census date'=>['F'=>0,'M'=>0,'total'=>0]];
    $missingDob=0;$invalidDob=0;$learnerTotal=0;
    foreach($rosterStmt->fetchAll() as $learner){
        $form=(int)$learner['form_level'];$sex=$learner['sex'];
        if(!isset($forms[$form])||!isset($forms[$form][$sex]))continue;
        $forms[$form][$sex]++;$forms[$form]['total']++;$learnerTotal++;
        if(!$learner['date_of_birth']){$band='Unknown';$missingDob++;}
        else{$birthDate=new DateTimeImmutable((string)$learner['date_of_birth']);if($birthDate>$censusDate){$band='DOB after census date';$invalidDob++;}else{$age=$birthDate->diff($censusDate)->y;$band=$age<10?'Under 10':($age<=14?'10–14':($age<=19?'15–19':'20+'));}}
        $ageBands[$band][$sex]++;$ageBands[$band]['total']++;
    }
    $overlapStmt=$pdo->prepare("SELECT COUNT(*) FROM student_enrolments e
        WHERE e.start_date<=:census_start AND (e.end_date IS NULL OR e.end_date>=:census_end)
          AND EXISTS (SELECT 1 FROM student_enrolments newer WHERE newer.student_id=e.student_id
            AND newer.start_date<=:newer_start AND (newer.end_date IS NULL OR newer.end_date>=:newer_end)
            AND (newer.start_date>e.start_date OR (newer.start_date=e.start_date AND newer.id>e.id)))");
    $overlapStmt->execute(['census_start'=>$day,'census_end'=>$day,'newer_start'=>$day,'newer_end'=>$day]);
    $staffRows=$pdo->query("SELECT role,COUNT(*) AS total FROM users WHERE active=1 AND role<>'Guardian' GROUP BY role")->fetchAll();
    $staffAccounts=['Administrator'=>0,'Head'=>0,'Teacher'=>0,'Bursar'=>0,'Clerk'=>0];
    foreach($staffRows as $staff)$staffAccounts[$staff['role']]=(int)$staff['total'];
    $censusYear=(int)$censusDate->format('Y');
    $returnStmt=$pdo->prepare('SELECT id,census_date FROM school_census_returns WHERE census_year=:year');
    $returnStmt->execute(['year'=>$censusYear]);
    $savedReturn=$returnStmt->fetch()?:null;
    $supplementalCounts=[];$facilityResponses=[];
    if($savedReturn){$countsStmt=$pdo->prepare('SELECT id,metric_domain,category,sex,form_level,metric_count FROM school_census_supplemental_counts WHERE census_return_id=:return_id ORDER BY metric_domain,category,form_level,sex');$countsStmt->execute(['return_id'=>$savedReturn['id']]);$supplementalCounts=$countsStmt->fetchAll();$facilityStmt=$pdo->prepare('SELECT indicator_code,response_value,numeric_value FROM school_census_facility_responses WHERE census_return_id=:return_id');$facilityStmt->execute(['return_id'=>$savedReturn['id']]);foreach($facilityStmt->fetchAll() as $indicator)$facilityResponses[$indicator['indicator_code']]=$indicator;}
    return ['census_date'=>$day,'school'=>$profile,'forms'=>$forms,'age_bands'=>$ageBands,'learner_total'=>$learnerTotal,'missing_dob'=>$missingDob,'invalid_dob'=>$invalidDob,'overlapping_enrolments'=>(int)$overlapStmt->fetchColumn(),'staff_accounts'=>$staffAccounts,'saved_return'=>$savedReturn,'supplemental_counts'=>$supplementalCounts,'facility_responses'=>$facilityResponses];
}
