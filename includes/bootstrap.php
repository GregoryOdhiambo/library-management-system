<?php
// Shared start-up file for the extended pages.

if (session_status() === PHP_SESSION_NONE) {
    session_start([
        'cookie_httponly' => true,
        'cookie_samesite' => 'Lax'
    ]);
}

$config = require __DIR__ . '/../config/app.php';
$features = require __DIR__ . '/../config/features.php';
$pdo = require __DIR__ . '/../config/database.php';

require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/../repositories/BookRepository.php';
require_once __DIR__ . '/../repositories/CatalogueRepository.php';
require_once __DIR__ . '/../repositories/LoanRepository.php';
require_once __DIR__ . '/../repositories/MemberRepository.php';
require_once __DIR__ . '/../repositories/ReservationRepository.php';
require_once __DIR__ . '/../repositories/RequestRepository.php';
require_once __DIR__ . '/../repositories/StatsRepository.php';
require_once __DIR__ . '/../repositories/RegistrationRepository.php';
require_once __DIR__ . '/../repositories/BookAdminRepository.php';
require_once __DIR__ . '/../repositories/UserRepository.php';
require_once __DIR__ . '/../repositories/SettingsRepository.php';

// Settings saved by the administrator override the defaults in config files.
$savedSettings = loadSettings($pdo);
foreach ($savedSettings as $key => $value) {
    if ($key === 'app_name') {
        $config['app_name'] = $value;
    } elseif (array_key_exists($key, $features)) {
        $features[$key] = $key === 'currency' ? $value : (int) $value;
    }
}

refreshSessionUser($pdo);
