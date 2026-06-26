<?php
$host = 'localhost';
$user = 'grupoh';
$pass = '2024wqes#6';
$db   = 'proyectoequh';

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    die("Error de conexión: " . $conn->connect_error);
}

$conn->set_charset("utf8");
?>