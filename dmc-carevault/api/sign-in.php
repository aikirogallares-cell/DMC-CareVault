<?php
/*
 * api/sign-in.php - sign-in for the clinic home page and the two sign-in pages.
 *   expectedArea "staff"   -> staff, doctor and admin accounts (goes to the PIN page).
 *   expectedArea "patient" -> patient accounts (goes to the patient page).
 *   expectedArea missing   -> both are checked.
 */
require __DIR__ . '/config.php';

$in       = read_body();
$username = trim((string)($in['username'] ?? ''));
$password = (string)($in['password'] ?? '');
$area     = (string)($in['expectedArea'] ?? 'any');

if (!in_array($area, ['staff', 'patient', 'any'], true)) {
    json_out(['success' => false, 'message' => 'Please use the sign-in page for your account.'], 400);
}
if ($username === '' || $password === '') {
    json_out(['success' => false, 'message' => 'Please enter your username and password.'], 400);
}

$pdo = db();

// 1. Staff, doctor and admin accounts.
if ($area !== 'patient') {
    $st = $pdo->prepare('SELECT * FROM users WHERE username = ?');
    $st->execute([$username]);
    $staff = $st->fetch();

    if ($staff && password_verify($password, $staff['password_hash'])) {
        if (!$staff['is_active']) {
            json_out(['success' => false, 'message' => 'This account is deactivated. Please contact the administrator.'], 403);
        }

        // Password is right. The user still has to enter the PIN.
        start_session();
        session_regenerate_id(true);
        unset($_SESSION['username']);
        $_SESSION['pending_user']  = $staff['username'];
        $_SESSION['pending_since'] = time();

        json_out(['success' => true, 'area' => 'staff', 'redirect' => 'clinic-pin.html']);
    }
}

// 2. Patient accounts (their own session name, so they never mix with staff).
if ($area !== 'staff') {
    $st = $pdo->prepare('SELECT id, password_hash, is_active, status, reject_reason FROM patient_accounts WHERE username = ?');
    $st->execute([$username]);
    $patient = $st->fetch();

    if ($patient && password_verify($password, $patient['password_hash'])) {
        if (!$patient['is_active']) {
            json_out(['success' => false, 'message' => 'This account is deactivated. Please contact the clinic.'], 403);
        }
        if ($patient['status'] === 'Pending') {
            json_out(['success' => false, 'message' => 'Your account is waiting for the clinic to approve it.'], 403);
        }
        if ($patient['status'] === 'Rejected') {
            $reason = $patient['reject_reason'] ? ' Reason: ' . $patient['reject_reason'] : '';
            json_out(['success' => false, 'message' => 'Your account was not approved.' . $reason], 403);
        }

        session_name('patient_session');
        session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'path' => '/']);
        session_start();
        session_regenerate_id(true);
        $_SESSION['patient_account_id'] = (int)$patient['id'];

        json_out(['success' => true, 'area' => 'patient', 'redirect' => 'patient/patientpage.html']);
    }
}

// Same message whether the username is unknown or the password is wrong.
log_action($username, 'unknown', 'Login failed', 'Wrong username or password (' . $area . ')');
json_out(['success' => false, 'message' => 'Wrong username or password.'], 401);