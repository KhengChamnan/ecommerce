<?php
session_destroy();
setMessage("You have been logged out successfully.", "info");
header('Location: index.php');
exit();
?>
