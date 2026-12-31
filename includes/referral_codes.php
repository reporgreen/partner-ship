<?php

function generateReferralCodeCandidate(): string
{
    return 'REF' . strtoupper(bin2hex(random_bytes(16)));
}

function isReferralCodeDuplicate(PDOException $exception): bool
{
    $errorInfo = $exception->errorInfo;

    return isset($errorInfo[1], $errorInfo[2])
        && (int) $errorInfo[1] === 1062
        && strpos(strtolower($errorInfo[2]), 'referral_code') !== false;
}

function insertWithUniqueReferralCode(PDO $pdo, callable $insert): string
{
    $maxAttempts = 5;

    for ($attempt = 0; $attempt < $maxAttempts; $attempt++) {
        $referralCode = generateReferralCodeCandidate();

        try {
            $insert($referralCode);
            return $referralCode;
        } catch (PDOException $exception) {
            if (!isReferralCodeDuplicate($exception) || $attempt === $maxAttempts - 1) {
                throw $exception;
            }
        }
    }

    throw new RuntimeException('Unable to allocate a unique referral code.');
}

function backfillMissingResellerReferralCodes(PDO $pdo): int
{
    $stmt = $pdo->query("
        SELECT id
        FROM users
        WHERE role = 'reseller'
          AND TRIM(COALESCE(referral_code, '')) = ''
        ORDER BY id
    ");
    $resellerIds = $stmt->fetchAll(PDO::FETCH_COLUMN);
    $update = $pdo->prepare("
        UPDATE users
        SET referral_code = ?
        WHERE id = ?
          AND role = 'reseller'
          AND TRIM(COALESCE(referral_code, '')) = ''
    ");
    $updatedCount = 0;
    $maxAttempts = 5;

    foreach ($resellerIds as $resellerId) {
        for ($attempt = 0; $attempt < $maxAttempts; $attempt++) {
            try {
                $update->execute([generateReferralCodeCandidate(), $resellerId]);
                $updatedCount += $update->rowCount();
                break;
            } catch (PDOException $exception) {
                if (!isReferralCodeDuplicate($exception) || $attempt === $maxAttempts - 1) {
                    throw $exception;
                }
            }
        }
    }

    return $updatedCount;
}
