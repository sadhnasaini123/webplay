<?php
header('Content-Type: application/json');
// API folder me jakar script chalayega
echo shell_exec("cd ../api && node check-wallet.js");
?>