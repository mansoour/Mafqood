<?php
// بدء الجلسة
session_start();

// حذف جميع بيانات الجلسة
$_SESSION = [];

// تدمير الجلسة
session_destroy();

// إعادة التوجيه للصفحة الرئيسية
header("Location: index.php");
exit;
?>