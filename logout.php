<?php
// logout.php - Proses logout
session_start();
session_destroy();
header("Location: login.php");
exit();
?>