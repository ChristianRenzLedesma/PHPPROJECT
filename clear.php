<?php
session_start();
$_SESSION['subjects'] = [];
header('Location: compute.php');
exit();