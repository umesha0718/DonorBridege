<?php
function dhEscape($v): string { return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function dhId($v): int {
    if ((!is_string($v) && !is_int($v)) || filter_var($v,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>4294967295]])===false) { throw new DomainException('Please enter a valid donor ID.'); }
    return (int)$v;
}
function dhStart(string $login,bool $readOnly=false): int {
    if (session_status()!==PHP_SESSION_ACTIVE) { session_start(); }
    header('Cache-Control: no-store'); header('X-Content-Type-Options: nosniff');
    $allowed=$readOnly?['GET']:['GET','POST'];
    if (!in_array($_SERVER['REQUEST_METHOD'],$allowed,true)) { header('Allow: '.implode(', ',$allowed)); http_response_code(405); exit('Method not allowed.'); }
    try { $id=dhId($_SESSION['user_id']??null); } catch (DomainException $e) { header('Location: '.$login,true,303); exit; }
    if (!is_string($_SESSION['csrf_token']??null) || $_SESSION['csrf_token']==='') { $_SESSION['csrf_token']=bin2hex(random_bytes(32)); }
    if ($_SERVER['REQUEST_METHOD']==='POST') {
        $token=$_POST['csrf_token']??null;
        if (!is_string($token) || !hash_equals($_SESSION['csrf_token'],$token)) { http_response_code(403); exit('Invalid form request. Reload the page.'); }
    }
    return $id;
}
function dhStaff(PDO $pdo,int $id,bool $lock=false): array {
    $q=$pdo->prepare("SELECT u.id,u.hospital_id,h.name AS hospital_name FROM users u JOIN hospitals h ON h.id=u.hospital_id WHERE u.id=? AND u.role='hospital_staff' AND u.is_active=1 AND h.is_active=1".($lock?' FOR UPDATE':''));
    $q->execute([$id]); $row=$q->fetch(PDO::FETCH_ASSOC);
    if (!$row) { throw new DomainException('An active hospital staff assignment is required.'); } return $row;
}
function dhDonor(PDO $pdo,int $id,bool $lock=false,bool $requireConsent=false): array {
    $q=$pdo->prepare("SELECT d.id,d.user_id,d.blood_group,d.last_donation_date,u.full_name FROM donors d JOIN users u ON u.id=d.user_id WHERE d.id=? AND u.role='donor' AND u.is_active=1".($requireConsent?' AND d.search_consent=1':'').($lock?' FOR UPDATE':''));
    $q->execute([$id]); $row=$q->fetch(PDO::FETCH_ASSOC);
    if (!$row) { throw new DomainException('No accessible donor was found. Check the donor ID and ask the donor to enable hospital search consent on their dashboard.'); } return $row;
}
function dhRecord(PDO $pdo,int $staffId,array $input): int {
    $donorId=dhId($input['donor_id']??null); $date=$input['donation_date']??null; $zone=new DateTimeZone('Asia/Colombo');
    if (!is_string($date) || !preg_match('/^[1-9][0-9]{3}-[0-9]{2}-[0-9]{2}$/D',$date)) { throw new DomainException('Please enter a valid donation date.'); }
    $parsed=DateTimeImmutable::createFromFormat('!Y-m-d',$date,$zone);
    if (!$parsed || $parsed->format('Y-m-d')!==$date || $parsed>new DateTimeImmutable('today',$zone)) { throw new DomainException('Donation date must be a real date, today or earlier.'); }
    if (($input['confirmed']??null)!=='1') { throw new DomainException('Please confirm the donor identity and completed donation.'); }
    try {
        $pdo->beginTransaction();
        // Recheck assignments under lock; never trust submitted hospital or staff IDs.
        $staff=dhStaff($pdo,$staffId,true); dhDonor($pdo,$donorId,true,true);
        $q=$pdo->prepare('INSERT INTO donation_history (donor_id,hospital_id,recorded_by,donation_date,recorded_at) VALUES (?,?,?,?,?)');
        $q->execute([$donorId,$staff['hospital_id'],$staffId,$date,gmdate('Y-m-d H:i:s')]); $id=(int)$pdo->lastInsertId();
        $q=$pdo->prepare('UPDATE donors SET is_first_time=0,last_donation_date=CASE WHEN last_donation_date IS NULL OR last_donation_date<? THEN ? ELSE last_donation_date END WHERE id=?');
        $q->execute([$date,$date,$donorId]); $pdo->commit(); return $id;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) { $pdo->rollBack(); }
        if ($e instanceof PDOException && (int)($e->errorInfo[1]??0)===1062) { throw new DomainException('A donation is already recorded for this donor on that date.'); }
        throw $e;
    }
}
function dhPage($v): int { return is_string($v) && filter_var($v,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>1000000]])!==false?(int)$v:1; }
function dhRows(PDO $pdo,string $scope,int $id,int $page): array {
    if (!in_array($scope,['donor_id','hospital_id'],true)) { throw new LogicException('Invalid scope.'); }
    $page=max(1,min(1000000,$page)); $offset=($page-1)*50;
    $q=$pdo->prepare("SELECT COUNT(*) FROM donation_history WHERE $scope=?"); $q->execute([$id]); $count=(int)$q->fetchColumn();
    $q=$pdo->prepare("SELECT r.id,r.donor_id,r.donation_date,h.name AS hospital_name,u.full_name FROM donation_history r JOIN hospitals h ON h.id=r.hospital_id JOIN donors d ON d.id=r.donor_id JOIN users u ON u.id=d.user_id WHERE r.$scope=? ORDER BY r.donation_date DESC,r.id DESC LIMIT 50 OFFSET $offset");
    $q->execute([$id]); return ['rows'=>$q->fetchAll(PDO::FETCH_ASSOC),'count'=>$count,'page'=>$page,'pages'=>max(1,(int)ceil($count/50))];
}
function dhDonorHistory(PDO $pdo,int $userId,int $page): array {
    $q=$pdo->prepare("SELECT d.id FROM donors d JOIN users u ON u.id=d.user_id WHERE u.id=? AND u.role='donor' AND u.is_active=1"); $q->execute([$userId]); $id=$q->fetchColumn();
    if ($id===false) { throw new DomainException('An active donor account is required.'); }
    return dhRows($pdo,'donor_id',(int)$id,$page)+['donor'=>dhDonor($pdo,(int)$id)];
}
function dhHospitalHistory(PDO $pdo,int $staffId,int $page): array { $staff=dhStaff($pdo,$staffId); return dhRows($pdo,'hospital_id',(int)$staff['hospital_id'],$page); }
