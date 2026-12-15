<?php
declare(strict_types=1);

function login_allowed(string $key, int $maxAttempts = 5, int $window = 900): bool
{
    $file = sys_get_temp_dir() . '/future_king_' . hash('sha256', $key) . '.json';
    $data = is_file($file) ? json_decode((string) file_get_contents($file), true) : null;
    $data = is_array($data) ? $data : ['count' => 0, 'start' => time()];
    if (time() - $data['start'] > $window) {
        $data = ['count' => 0, 'start' => time()];
    }
    if ($data['count'] >= $maxAttempts) {
        file_put_contents($file, json_encode($data), LOCK_EX);
        return false;
    }
    $data['count']++;
    file_put_contents($file, json_encode($data), LOCK_EX);
    return true;
}

function clear_login_attempts(string $key): void
{
    $file = sys_get_temp_dir() . '/future_king_' . hash('sha256', $key) . '.json';
    if (is_file($file)) {
        unlink($file);
    }
}
