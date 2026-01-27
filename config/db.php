<?php

$host = "";
$user = "";
$password = "";
$db = "blogManagement";

$conn = mysqli_connect($host, $user, $password, $db);
if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}