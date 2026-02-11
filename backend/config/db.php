<?php
$host = "localhost";
$user = "redhash_webplay";
$pass = "h6B,knTD*m9mC=jt"; 
$dbname = "redhash_webplay"; 

$conn = new mysqli($host, $user, $pass, $dbname);

// Connection Check
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
?>