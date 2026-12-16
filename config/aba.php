<?php

$smtpPort = (int) env('SMTP_PORT', 465);
$smtpSecureEnv = env('SMTP_SECURE');
$smtpSecure = $smtpSecureEnv !== null && $smtpSecureEnv !== ''
    ? filter_var($smtpSecureEnv, FILTER_VALIDATE_BOOLEAN)
    : $smtpPort === 465;

$frontendRootEnv = trim((string) env('FRONTEND_ROOT', ''));
if ($frontendRootEnv === '') {
    $frontendRoot = base_path('frontend');
} elseif (preg_match('/^(?:[A-Za-z]:[\\\\\/]|[\\\\\/])/', $frontendRootEnv)) {
    $frontendRoot = $frontendRootEnv;
} else {
    $frontendRoot = base_path($frontendRootEnv);
}

return [
    'jwt_secret' => (string) env('JWT_SECRET', ''),
    'jwt_expires_in' => (string) env('JWT_EXPIRES_IN', '8h'),
    'cors_origins' => array_values(array_filter(
        array_map('trim', explode(',', (string) env('CORS_ORIGINS', ''))),
        static fn (string $origin): bool => $origin !== ''
    )),
    'rate_limit_disabled' => filter_var(
        env('RATE_LIMIT_DISABLED', env('APP_ENV', 'production') === 'testing'),
        FILTER_VALIDATE_BOOLEAN
    ),
    'frontend_root' => $frontendRoot,
    'smtp' => [
        'host' => (string) env('SMTP_HOST', 'smtp.gmail.com'),
        'port' => $smtpPort,
        'secure' => $smtpSecure,
        'user' => trim((string) env('SMTP_USER', '')),
        'pass' => preg_replace('/\s+/', '', (string) env('SMTP_PASS', '')) ?? '',
        'from_name' => (string) env('SMTP_FROM_NAME', "Bustanul Athfal 'Aisyiyah Pacitan"),
    ],
    'admin_initial' => [
        'username' => trim((string) env('ADMIN_INITIAL_USERNAME', '')),
        'email' => trim((string) env('ADMIN_INITIAL_EMAIL', '')),
        'password' => (string) env('ADMIN_INITIAL_PASSWORD', ''),
        'name' => trim((string) env('ADMIN_INITIAL_NAME', 'Tata Usaha BA Aisyiyah Pacitan')),
    ],
];
