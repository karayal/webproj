<?php
session_start();
require_once '../db.php.inc';

echo "Session started";
echo "DB connected";
echo "GET POST: " . print_r($_POST, true);
?>
