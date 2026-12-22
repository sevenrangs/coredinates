<?php
/**
 * Logout Admin - TPScoredinates
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';

logout_admin();

start_secure_session();
set_flash('info', 'Anda telah keluar dari sesi Admin.');

header('Location: ../login.php');
exit;
