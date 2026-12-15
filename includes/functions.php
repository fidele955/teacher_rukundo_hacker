<?php
declare(strict_types=1);

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function redirect(string $path): never
{
    header('Location: ' . $path);
    exit;
}

function log_activity(PDO $pdo, ?int $userId, string $eventType, ?string $description = null): void
{
    $stmt = $pdo->prepare('INSERT INTO activity_logs (user_id,event_type,description,ip_address,user_agent) VALUES (?,?,?,?,?)');
    $stmt->execute([$userId, $eventType, $description, $_SERVER['REMOTE_ADDR'] ?? null, substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 255)]);
}
