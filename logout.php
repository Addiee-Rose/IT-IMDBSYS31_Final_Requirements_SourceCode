<?php
require 'db.php';

$_SESSION = [];     // clear session data
session_destroy();  // end the session

header("Location: login.php");
exit;
