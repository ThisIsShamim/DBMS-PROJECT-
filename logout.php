<?php
session_start();
session_destroy(); // সেশন মুছে ফেলা
header("Location: index.php"); // আবার ম্যাপ পেজে ফেরত পাঠানো
exit;
?>