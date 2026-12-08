<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/auth.php';

$user = current_user();
if (!$user || !in_array($user['role'], ['Administrator', 'Head'], true)) {
    http_response_code(403);
    exit('Access denied.');
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf()) {
    http_response_code(419);
    exit('This form has expired. Refresh the page and try again.');
}

$operation = (string)($_POST['operation'] ?? '');
$termId = filter_var($_POST['term_id'] ?? null, FILTER_VALIDATE_INT);
$classId = filter_var($_POST['class_id'] ?? null, FILTER_VALIDATE_INT);
$back = '../?page=academics&tab=timetable'.($termId ? '&term_id='.(int)$termId : '').($classId ? '&class_id='.(int)$classId : '');
$pdo = db();

try {
    if ($operation === 'delete') {
        $slotId = filter_var($_POST['slot_id'] ?? null, FILTER_VALIDATE_INT);
        if (!$slotId) throw new DomainException('Select a valid timetable period.');
        $pdo->beginTransaction();
        $query = $pdo->prepare('SELECT id,class_id,term_id FROM timetable_slots WHERE id=:id FOR UPDATE');
        $query->execute(['id'=>$slotId]);
        $slot = $query->fetch();
        if (!$slot) throw new DomainException('Timetable period not found.');
        $delete = $pdo->prepare('DELETE FROM timetable_slots WHERE id=:id');
        $delete->execute(['id'=>$slotId]);
        audit_log('timetable.period_removed', 'timetable_slots', (int)$slotId, ['class_id'=>(int)$slot['class_id'], 'term_id'=>(int)$slot['term_id']]);
        $pdo->commit();
        $_SESSION['notice'] = 'Timetable period removed.';
        header('Location: '.$back);
        exit;
    }

    if (!in_array($operation, ['create', 'update'], true) || !$termId || !$classId) {
        throw new DomainException('Choose a valid term and class.');
    }
    $slotId = null;
    if ($operation === 'update') {
        $slotId = filter_var($_POST['slot_id'] ?? null, FILTER_VALIDATE_INT);
        if (!$slotId) throw new DomainException('Select a valid timetable period.');
    }
    $allocationId = filter_var($_POST['class_subject_id'] ?? null, FILTER_VALIDATE_INT);
    $weekday = filter_var($_POST['weekday'] ?? null, FILTER_VALIDATE_INT);
    $period = filter_var($_POST['period_number'] ?? null, FILTER_VALIDATE_INT);
    $start = (string)($_POST['starts_at'] ?? '');
    $end = (string)($_POST['ends_at'] ?? '');
    $venue = trim((string)($_POST['venue'] ?? ''));
    if (!$allocationId || $weekday === false || $weekday < 1 || $weekday > 6 || $period === false || $period < 1 || $period > 12
        || !preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $start) || !preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $end)
        || $start >= $end || strlen($venue) > 80) {
        throw new DomainException('Enter a weekday, period number, valid time range and venue.');
    }

    $pdo->beginTransaction();
    $termLock = $pdo->prepare('SELECT academic_year FROM school_terms WHERE id=:term FOR UPDATE');
    $termLock->execute(['term'=>$termId]);
    $termYear = $termLock->fetchColumn();
    if (!$termYear) throw new DomainException('The selected school term no longer exists.');

    if ($operation === 'update') {
        $slotQuery = $pdo->prepare('SELECT id,class_id,term_id,weekday,period_number,starts_at,ends_at,venue FROM timetable_slots WHERE id=:id FOR UPDATE');
        $slotQuery->execute(['id'=>$slotId]);
        $existing = $slotQuery->fetch();
        if (!$existing || (int)$existing['class_id'] !== (int)$classId || (int)$existing['term_id'] !== (int)$termId) {
            throw new DomainException('This timetable period is no longer in the selected class and term. Reload the page and try again.');
        }
    }

    $contextQuery = $pdo->prepare('SELECT cs.id,cs.class_id,COALESCE(cs.teacher_id,c.class_teacher_id) AS teacher_id,c.academic_year,t.academic_year AS term_year FROM class_subjects cs JOIN class_groups c ON c.id=cs.class_id JOIN school_terms t ON t.id=:term WHERE cs.id=:allocation AND cs.class_id=:class FOR UPDATE');
    $contextQuery->execute(['term'=>$termId, 'allocation'=>$allocationId, 'class'=>$classId]);
    $context = $contextQuery->fetch();
    if (!$context || (int)$context['academic_year'] !== (int)$context['term_year'] || (int)$context['term_year'] !== (int)$termYear) {
        throw new DomainException('The selected class, subject and term do not match.');
    }

    $excludeSql = $operation === 'update' ? ' AND ts.id<>:exclude_id' : '';
    $conflict = $pdo->prepare('SELECT ts.id FROM timetable_slots ts WHERE ts.term_id=:term AND ts.weekday=:weekday AND ts.class_id=:class AND ts.starts_at<:class_end AND ts.ends_at>:class_start'.$excludeSql.' LIMIT 1 FOR UPDATE');
    $params = ['term'=>$termId, 'weekday'=>$weekday, 'class'=>$classId, 'class_end'=>$end.':00', 'class_start'=>$start.':00'];
    if ($slotId) $params['exclude_id'] = $slotId;
    $conflict->execute($params);
    if ($conflict->fetch()) throw new DomainException('This class already has a period at an overlapping time.');

    if ($context['teacher_id']) {
        $conflict = $pdo->prepare('SELECT id FROM timetable_slots WHERE term_id=:term AND weekday=:weekday AND teacher_id=:teacher AND starts_at<:teacher_end AND ends_at>:teacher_start'.($slotId ? ' AND id<>:exclude_id' : '').' LIMIT 1 FOR UPDATE');
        $params = ['term'=>$termId, 'weekday'=>$weekday, 'teacher'=>$context['teacher_id'], 'teacher_end'=>$end.':00', 'teacher_start'=>$start.':00'];
        if ($slotId) $params['exclude_id'] = $slotId;
        $conflict->execute($params);
        if ($conflict->fetch()) throw new DomainException('The assigned teacher already has a class at an overlapping time.');
    }

    if ($venue !== '') {
        $conflict = $pdo->prepare('SELECT id FROM timetable_slots WHERE term_id=:term AND weekday=:weekday AND LOWER(venue)=LOWER(:venue) AND starts_at<:room_end AND ends_at>:room_start'.($slotId ? ' AND id<>:exclude_id' : '').' LIMIT 1 FOR UPDATE');
        $params = ['term'=>$termId, 'weekday'=>$weekday, 'venue'=>$venue, 'room_end'=>$end.':00', 'room_start'=>$start.':00'];
        if ($slotId) $params['exclude_id'] = $slotId;
        $conflict->execute($params);
        if ($conflict->fetch()) throw new DomainException('This venue is already booked at an overlapping time.');
    }

    if ($operation === 'update') {
        $update = $pdo->prepare('UPDATE timetable_slots SET class_subject_id=:allocation,teacher_id=:teacher,weekday=:weekday,period_number=:period,starts_at=:start,ends_at=:end,venue=:venue WHERE id=:id');
        $update->execute(['allocation'=>$allocationId, 'teacher'=>$context['teacher_id'], 'weekday'=>$weekday, 'period'=>$period, 'start'=>$start.':00', 'end'=>$end.':00', 'venue'=>$venue ?: null, 'id'=>$slotId]);
        audit_log('timetable.period_updated', 'timetable_slots', (int)$slotId, ['class_id'=>(int)$classId, 'term_id'=>(int)$termId, 'weekday'=>$weekday, 'period'=>$period]);
        $_SESSION['notice'] = 'Timetable period updated.';
    } else {
        $insert = $pdo->prepare('INSERT INTO timetable_slots (term_id,class_id,class_subject_id,teacher_id,weekday,period_number,starts_at,ends_at,venue,created_by) VALUES (:term,:class,:allocation,:teacher,:weekday,:period,:start,:end,:venue,:user)');
        $insert->execute(['term'=>$termId, 'class'=>$classId, 'allocation'=>$allocationId, 'teacher'=>$context['teacher_id'], 'weekday'=>$weekday, 'period'=>$period, 'start'=>$start.':00', 'end'=>$end.':00', 'venue'=>$venue ?: null, 'user'=>$user['id']]);
        $slotId = (int)$pdo->lastInsertId();
        audit_log('timetable.period_created', 'timetable_slots', $slotId, ['class_id'=>$classId, 'teacher_id'=>$context['teacher_id'], 'weekday'=>$weekday, 'period'=>$period]);
        $_SESSION['notice'] = 'Timetable period added.';
    }
    $pdo->commit();
} catch (DomainException $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    $_SESSION['error'] = $e->getMessage();
} catch (PDOException $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log('Timetable save failed: '.$e->getMessage());
    $_SESSION['error'] = $e->getCode() === '23000' ? 'That class or teacher already has a period with this number.' : 'Could not save this timetable period.';
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log('Timetable save failed: '.$e->getMessage());
    $_SESSION['error'] = 'Could not save this timetable period.';
}
header('Location: '.$back);
exit;
