<?php
require_once 'includes/bootstrap.php';
if (user()) audit('logout');
$_SESSION = []; session_destroy();
redirect('index.php');
