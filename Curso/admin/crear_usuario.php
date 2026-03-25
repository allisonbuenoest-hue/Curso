<?php
require_once "../conexion.php";

if($_POST){

$nombre=$_POST['nombre'];
$correo=$_POST['correo'];
$password=$_POST['password'];

$conn->query("INSERT INTO usuarios(nombre,correo,password,rol)
VALUES('$nombre','$correo','$password','estudiante')");

header("Location: usuarios.php");

}
?>

<!DOCTYPE html>
<html>

<head>

<title>Crear Estudiante</title>

<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">

</head>

<body class="bg-light">

<div class="container mt-5">

<h3>Nuevo Estudiante</h3>

<form method="POST">

<div class="mb-3">
<label>Nombre</label>
<input type="text" name="nombre" class="form-control" required>
</div>

<div class="mb-3">
<label>Correo</label>
<input type="email" name="correo" class="form-control" required>
</div>

<div class="mb-3">
<label>Contraseña</label>
<input type="text" name="password" class="form-control" required>
</div>

<button class="btn btn-success">
Guardar
</button>

</form>

</div>

</body>
</html>
