<?php

require_once "../conexion.php";

$id = intval($_GET['id']);
$curso = intval($_GET['curso']);

$stmt = $conn->prepare("DELETE FROM diapositivas WHERE id_diapositiva=?");
$stmt->bind_param("i",$id);
$stmt->execute();

header("Location: diapositivas.php?curso=".$curso);