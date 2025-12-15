<?php
$host="localhost";
$user="root";
$pass="";
$db="kardata";

$conn=new mysqli($host,$user,$pass,$db);
if($conn->connect_error){
  die("Error de conexión");
}
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
