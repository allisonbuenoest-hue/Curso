<?php
require_once "../conexion.php";

$id=$_GET['id'];

$conn->query("DELETE FROM cursos WHERE id_curso=$id");

header("Location: cursos.php");
?>