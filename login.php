
<?php
include "config/conexion.php";

$correo=$_POST['correo'];
$pass=$_POST['password'];
$rol=$_POST['rol'];

$q=$conn->prepare("SELECT * FROM usuarios WHERE correo=? AND rol=?");
$q->bind_param("ss",$correo,$rol);
$q->execute();
$res=$q->get_result();

if($res->num_rows==1){
  $u=$res->fetch_assoc();
  if(password_verify($pass,$u['password'])){
    $_SESSION['id']=$u['id'];
    $_SESSION['rol']=$rol;
    header("Location: roles/$rol/dashboard.php");
  }else{
    echo "Contraseña incorrecta";
  }
}else{
  echo "Usuario no encontrado";
}
?>
