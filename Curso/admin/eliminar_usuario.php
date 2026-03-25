<?php
require_once "../conexion.php";

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: usuarios.php");
    exit();
}

$id_usuario = intval($_GET['id']);

$stmt = $conn->prepare("DELETE FROM usuarios WHERE id_usuario = ? AND rol = 'estudiante'");
$stmt->bind_param('i', $id_usuario);
$stmt->execute();
$stmt->close();

header("Location: usuarios.php");
exit();
