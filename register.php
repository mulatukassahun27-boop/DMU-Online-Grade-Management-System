<?php
session_start();
// Redirect external registration attempts back to official login portal
header("Location: index.php?error=unauthorized");
exit();
?>
