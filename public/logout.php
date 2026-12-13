<?php

session_start();

$_SESSION = [];

session_destroy();

header("Location: /tanda-terima-ntp/public/login.php");
exit;
