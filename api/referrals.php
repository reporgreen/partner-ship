<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/referral_tracking.php';

header('Content-Type: application/json');
header('Cache-Control: no-store');

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || ($_GET['action'] ?? '') !== 'click') {
    sendJsonResponse(['success' => false, 'message' => 'Unsupported referral request.'], 405);
}

$input = json_decode(file_get_contents('php://input'), true);
if (!is_array($input) || !is_string($input['referral_code'] ?? null) || !is_string($input['visit_token'] ?? null)) {
    sendJsonResponse(['success' => false, 'message' => 'A valid referral code and visit token are required.'], 400);
}

$referralCode = trim($input['referral_code']);
$visitToken = strtolower(trim($input['visit_token']));

if ($referralCode === '' || strlen($referralCode) > 50 || !preg_match('/\A[a-f0-9]{32}\z/', $visitToken)) {
    sendJsonResponse(['success' => false, 'message' => 'A valid referral code and visit token are required.'], 400);
}

$reseller = findActiveResellerByReferralCode($pdo, $referralCode);
if (!$reseller) {
    sendJsonResponse(['success' => false, 'message' => 'Referral code is invalid or inactive.'], 404);
}

$cookieOptions = null;
$signedVisitorCookie = null;
try {
    $signingSecret = getReferralCookieSigningSecret();
    $visitorToken = verifyReferralVisitorCookie($_COOKIE['partnership_referral_visitor'] ?? null, $signingSecret);

    if ($visitorToken === null) {
        $visitorToken = generateReferralVisitorToken();
        $signedVisitorCookie = signReferralVisitorToken($visitorToken, $signingSecret);
        $appPath = str_replace('\\', '/', dirname(dirname($_SERVER['SCRIPT_NAME'] ?? '/api/referrals.php')));
        $cookiePath = ($appPath === '.' || $appPath === '/') ? '/' : rtrim($appPath, '/') . '/';
        $isSecure = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== '' && strtolower($_SERVER['HTTPS']) !== 'off';

        $cookieOptions = [
            'expires' => time() + (30 * 24 * 60 * 60),
            'path' => $cookiePath,
            'secure' => $isSecure,
            'httponly' => true,
            'samesite' => 'Lax'
        ];
    }
} catch (Throwable $exception) {
    error_log('Unable to prepare signed referral visitor token: ' . $exception->getMessage());
    sendJsonResponse(['success' => false, 'message' => 'Referral tracking is temporarily unavailable.'], 503);
}

if ($cookieOptions !== null && !setcookie('partnership_referral_visitor', $signedVisitorCookie, $cookieOptions)) {
    error_log('Unable to set signed referral visitor cookie.');
    sendJsonResponse(['success' => false, 'message' => 'Referral tracking is temporarily unavailable.'], 503);
}

try {
    $clickRecorded = recordReferralClick($pdo, (int) $reseller['id'], $visitorToken, $visitToken);
    $attribution = getFirstClickReferralAttribution($pdo, $visitorToken);

    if (!$attribution) {
        throw new RuntimeException('Referral click was recorded without a valid attribution.');
    }

    sendJsonResponse([
        'success' => true,
        'click_recorded' => $clickRecorded,
        'attribution' => $attribution
    ]);
} catch (Throwable $exception) {
    error_log('Referral click tracking failed: ' . $exception->getMessage());
    sendJsonResponse(['success' => false, 'message' => 'Referral tracking is temporarily unavailable.'], 500);
}
