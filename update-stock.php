<?php
require __DIR__ . '/staff-only.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit('Please use the stock update form.');
}

$token = $_POST['csrf_token'] ?? '';

if (
    !is_string($token) ||
    !hash_equals($_SESSION['csrf_token'], $token)
) {
    http_response_code(403);
    exit('Invalid request. Reload the stock page.');
}

$stockForm = $_POST['stock_form'] ?? '';
$formState = is_string($stockForm) ? ($_SESSION['stock_forms'][$stockForm] ?? null) : null;
if (!is_array($formState) || $formState['hospital_id'] !== (int)$staff['hospital_id']) {
    $_SESSION['stock_notice'] = 'This stock form has expired. Review the current counts and try again.';
    header('Location: stock.php', true, 303); exit;
}
$bloodGroup = $_POST['blood_group'] ?? '';
$component = $_POST['component'] ?? '';
$reason = $_POST['reason'] ?? '';

$units = filter_input(
    INPUT_POST,
    'units_available',
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 0, 'max_range' => 65535]]
);

$bloodGroups = [
    'A+', 'A-', 'B+', 'B-',
    'AB+', 'AB-', 'O+', 'O-'
];

$components = [
    'whole_blood', 'red_cells', 'platelets', 'plasma'
];

if (
    !is_string($bloodGroup) ||
    !in_array($bloodGroup, $bloodGroups, true) ||
    !is_string($component) ||
    !in_array($component, $components, true) ||
    $units === false ||
    $units === null ||
    !is_string($reason)
) {
    http_response_code(400);
    exit('Please enter valid stock details.');
}

$reason = trim($reason);

if ($reason === '' || mb_strlen($reason, 'UTF-8') > 255) {
    http_response_code(400);
    exit('Please enter an update reason of 1 to 255 characters.');
}
try {
    $pdo->beginTransaction();

    // Serialize stock updates for this hospital.
    $lock = $pdo->prepare(
        'SELECT id FROM hospitals
         WHERE id = ? AND is_active = 1
         FOR UPDATE'
    );
    $lock->execute([$staff['hospital_id']]);

    if ($lock->fetchColumn() === false) {
        $pdo->rollBack();
        http_response_code(403);
        exit('An active hospital is required.');
    }

    $find = $pdo->prepare(
        'SELECT id, units_available, updated_at, (SELECT COALESCE(MAX(h.id),0) FROM blood_stock_history h WHERE h.stock_id = blood_stock.id) AS revision
         FROM blood_stock
         WHERE hospital_id = ?
           AND blood_group = ?
           AND component = ?
         FOR UPDATE'
    );
    $find->execute([
        $staff['hospital_id'],
        $bloodGroup,
        $component
    ]);

    $existing = $find->fetch();
    $expected = $formState['snapshot'][$bloodGroup . ':' . $component] ?? null;
    $current = $existing ? [(int)$existing['units_available'], (string)$existing['updated_at'], (int)$existing['revision']] : null;
    if ($current !== $expected) {
        $pdo->rollBack();
        unset($_SESSION['stock_forms'][$stockForm]);
        $_SESSION['stock_notice'] = 'Stock changed after you opened the page. Your update was not saved. Review the latest count and submit again.';
        header('Location: stock.php', true, 303); exit;
    }
    $previousUnits = $existing
        ? (int) $existing['units_available']
        : null;

    if ($existing) {
        $stockId = (int) $existing['id'];

        $save = $pdo->prepare(
            'UPDATE blood_stock
             SET units_available = ?,
                 updated_by = ?,
                 updated_at = UTC_TIMESTAMP()
             WHERE id = ? AND hospital_id = ?'
        );
        $save->execute([
            $units,
            $staff['id'],
            $stockId,
            $staff['hospital_id']
        ]);
    } else {
        $save = $pdo->prepare(
            'INSERT INTO blood_stock
                (hospital_id, blood_group, component,
                 units_available, updated_by, updated_at)
             VALUES (?, ?, ?, ?, ?, UTC_TIMESTAMP())'
        );
        $save->execute([
            $staff['hospital_id'],
            $bloodGroup,
            $component,
            $units,
            $staff['id']
        ]);

        $stockId = (int) $pdo->lastInsertId();
    }

    $history = $pdo->prepare(
        'INSERT INTO blood_stock_history
            (stock_id, previous_units, new_units,
             reason, changed_by, changed_at)
         VALUES (?, ?, ?, ?, ?, UTC_TIMESTAMP())'
    );
    $history->execute([
        $stockId,
        $previousUnits,
        $units,
        $reason,
        $staff['id']
    ]);

    $pdo->commit();
    unset($_SESSION['stock_forms'][$stockForm]);

    $_SESSION['stock_notice'] =
        'Stock count and update history were saved.';

    header('Location: stock.php', true, 303);
    exit;

} catch (PDOException $error) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    http_response_code(500);
    exit('Stock could not be saved. Please try again.');
}