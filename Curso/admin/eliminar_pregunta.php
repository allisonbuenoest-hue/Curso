<?php
require_once "../conexion.php";

$id=intval($_GET['id']);
$curso=intval($_GET['curso']);

$conn->query("DELETE FROM opciones WHERE pregunta_id=$id");
$conn->query("DELETE FROM preguntas WHERE id_pregunta=$id");

header("Location: preguntas.php?id=".$curso);
?>