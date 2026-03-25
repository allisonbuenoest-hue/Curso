<?php
require_once "../conexion.php";

$sql="SELECT * FROM usuarios WHERE rol IN('estudiante','usuario')";
$result=$conn->query($sql);
?>

<!DOCTYPE html>
<html>

<head>

<title>Usuarios</title>

<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">

</head>

<body class="bg-light">

<div class="container mt-5">

<a href="index.php" class="btn btn-outline-secondary mb-3">
← Volver al Panel
</a>

<h3>Estudiantes</h3>

<a href="crear_usuario.php" class="btn btn-success mb-3">
➕ Nuevo Estudiante
</a>

<table class="table table-bordered table-hover">

<tr class="table-dark">
<th>Nombre</th>
<th>Correo</th>
<th>Acciones</th>
</tr>

<?php

if($result->num_rows==0){
echo "<tr><td colspan='3' class='text-center'>No hay estudiantes</td></tr>";
}

while($u=$result->fetch_assoc()){
?>

<tr>

<td><?php echo $u['nombre']; ?></td>

<td><?php echo $u['correo']; ?></td>

<td>

<a href="editar_usuario.php?id=<?php echo $u['id_usuario']; ?>" class="btn btn-warning btn-sm">
Editar
</a>

<a href="eliminar_usuario.php?id=<?php echo $u['id_usuario']; ?>" class="btn btn-danger btn-sm"
onclick="return confirm('¿Eliminar usuario?')">
Eliminar
</a>

</td>

</tr>

<?php } ?>

</table>

</div>

</body>
</html>
