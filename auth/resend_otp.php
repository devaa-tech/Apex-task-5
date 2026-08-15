<?php
/**
 * JobConnect - Resend OTP Handler
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$userId = $_SESSION['pending_otp_user_id'] ?? null;

if (!$userId) {
    setFlash('error', 'No pending OTP verification session found.');
    header("Location: " . BASE_URL . "/auth/login.php");
    exit;
}

$db = getDB();

// Delete old OTP record for user
$stmtDel = $db->prepare("DELETE FROM otp_verification WHERE user_id = :user_id");
$stmtDel->execute(['user_id' => $userId]);

// Generate fresh OTP Code
$newOtpCode  = generateOTPCode();
$newOtpHash  = hashOTP($newOtpCode);
$newExpires  = date('Y-m-d H:i:s', strtotime('+10 minutes'));

$stmtInsert = $db->prepare("
    INSERT INTO otp_verification (user_id, otp_code, otp_hash, attempts, expires_at)
    VALUES (:user_id, :code, :hash, 0, :expires)
");
$stmtInsert->execute([
    'user_id' => $userId,
    'code'    => $newOtpCode,
    'hash'    => $newOtpHash,
    'expires' => $newExpires
]);

$_SESSION['latest_dev_otp'] = $newOtpCode;

setFlash('success', 'A new 6-digit OTP code has been generated and sent!');
header("Location: " . BASE_URL . "/auth/verify_otp.php");
exit;
