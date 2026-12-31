<?php

function getReferralCookieSigningSecret(): string
{
    $secret = getenv('PARTNERSHIP_REFERRAL_HMAC_SECRET');

    if (!is_string($secret) || strlen($secret) < 32) {
        throw new RuntimeException('Referral cookie signing secret is missing or too short.');
    }

    return $secret;
}

function generateReferralVisitorToken(): string
{
    return bin2hex(random_bytes(32));
}

function signReferralVisitorToken(string $visitorToken, string $secret): string
{
    return $visitorToken . '.' . hash_hmac('sha256', $visitorToken, $secret);
}

function verifyReferralVisitorCookie($cookieValue, string $secret): ?string
{
    if (!is_string($cookieValue) || !preg_match('/\A([a-f0-9]{64})\.([a-f0-9]{64})\z/', $cookieValue, $matches)) {
        return null;
    }

    $visitorToken = $matches[1];
    $signature = $matches[2];
    $expectedSignature = hash_hmac('sha256', $visitorToken, $secret);

    return hash_equals($expectedSignature, $signature) ? $visitorToken : null;
}

function findActiveResellerByReferralCode(PDO $pdo, string $referralCode): ?array
{
    $stmt = $pdo->prepare("
        SELECT id, referral_code
        FROM users
        WHERE referral_code = ?
          AND role = 'reseller'
          AND status = 1
        LIMIT 1
    ");
    $stmt->execute([$referralCode]);
    $reseller = $stmt->fetch();

    return $reseller ?: null;
}

function isReferralVisitDuplicate(PDOException $exception): bool
{
    $errorInfo = $exception->errorInfo;

    return isset($errorInfo[1], $errorInfo[2])
        && (int) $errorInfo[1] === 1062
        && strpos(strtolower($errorInfo[2]), 'visit_token') !== false;
}

function recordReferralClick(PDO $pdo, int $resellerId, string $visitorToken, string $visitToken): bool
{
    $stmt = $pdo->prepare("
        INSERT INTO referral_clicks (reseller_id, visitor_token, visit_token)
        VALUES (?, ?, ?)
    ");

    try {
        $stmt->execute([$resellerId, $visitorToken, $visitToken]);
        return true;
    } catch (PDOException $exception) {
        if (isReferralVisitDuplicate($exception)) {
            return false;
        }

        throw $exception;
    }
}

function getFirstClickReferralAttribution(PDO $pdo, string $visitorToken): ?array
{
    $stmt = $pdo->prepare("
        SELECT clicks.reseller_id, users.referral_code, clicks.clicked_at,
               DATE_ADD(clicks.clicked_at, INTERVAL 30 DAY) AS expires_at
        FROM referral_clicks AS clicks
        JOIN users ON users.id = clicks.reseller_id AND users.role = 'reseller'
        WHERE clicks.visitor_token = ?
          AND clicks.clicked_at >= DATE_SUB(CURRENT_TIMESTAMP, INTERVAL 30 DAY)
        ORDER BY clicks.clicked_at ASC, clicks.id ASC
        LIMIT 1
    ");
    $stmt->execute([$visitorToken]);
    $attribution = $stmt->fetch();

    if (!$attribution) {
        return null;
    }

    $attribution['reseller_id'] = (int) $attribution['reseller_id'];
    return $attribution;
}
