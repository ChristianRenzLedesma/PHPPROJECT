<?php
session_start();
if (isset($_GET['index']) && isset($_SESSION['subjects'][$_GET['index']])) {
    unset($_SESSION['subjects'][$_GET['index']]);
    $_SESSION['subjects'] = array_values($_SESSION['subjects']); // Re-index array
}
header('Location: compute.php');
exit();