<?php
/**
 * Xử lý đăng xuất
 */

session_start();
session_destroy();

header('Location: ../login.php');
exit();
?>
