<?php
require_once "../conexion.php";

if (!$_POST) { header("Location: cursos.php"); exit; }

$id          = intval(trim($_POST['id']          ?? 0));
$titulo      = trim($_POST['titulo']      ?? '');
$descripcion = trim($_POST['descripcion'] ?? '');
$tiempo      = trim($_POST['tiempo']      ?? '');

if (!$id) { header("Location: cursos.php"); exit; }

$stmt = $conn->prepare("UPDATE cursos SET titulo=?, descripcion=?, tiempo=? WHERE id_curso=?");
$stmt->bind_param("sssi", $titulo, $descripcion, $tiempo, $id);
$stmt->execute();
$stmt->close();

header("Location: cursos.php?msg=actualizado");
exit;