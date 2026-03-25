<?php
session_start();
require_once "../conexion.php";

$curso_id = $_GET['id'];

$curso = $conn->query("SELECT titulo FROM cursos WHERE id_curso=$curso_id");
$c = $curso->fetch_assoc();

$usuarios = $conn->query("SELECT * FROM usuarios WHERE rol IN('estudiante','usuario') ORDER BY nombre ASC");
?>

<!DOCTYPE html>
<html>
<head>

<title>Asignar Curso</title>

<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">

</head>

<body class="bg-light">

<div class="container mt-5">

<a href="cursos.php" class="btn btn-secondary mb-3">
← Volver
</a>

<h3>Asignar curso: <?php echo $c['titulo']; ?></h3>

<form action="guardar_asignacion.php" method="POST">

<input type="hidden" name="curso_id" value="<?php echo $curso_id; ?>">

<table class="table table-bordered">

<tr>
<th></th>
<th>Nombre</th>
<th>Correo</th>
</tr>

<?php while($u=$usuarios->fetch_assoc()){ ?>

<tr>

<td>
<input type="checkbox" name="usuarios[]" value="<?php echo $u['id_usuario']; ?>">
</td>

<td><?php echo $u['nombre']; ?></td>

<td><?php echo $u['correo']; ?></td>

</tr>

<?php } ?>

</table>

<button class="btn btn-success">
Asignar Curso
</button>

</form>

</div>

</body>
</html>
