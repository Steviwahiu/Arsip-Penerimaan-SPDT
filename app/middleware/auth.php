
<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../helpers/functions.php';

if (!isset($_SESSION['user'])) {
    redirect('/tanda-terima-ntp/public/login.php');
}
