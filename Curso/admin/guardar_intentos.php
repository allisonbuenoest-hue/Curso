<?php
require_once "../conexion.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: cursos.php");
    exit();
}

$curso_id = intval($_POST['curso_id'] ?? 0);
$intentos = intval($_POST['intentos'] ?? 1);

if ($intentos < 1) $intentos = 1;
if ($intentos > 10) $intentos = 10;

if ($curso_id) {
    $stmt = $conn->prepare("UPDATE cursos SET intentos = ? WHERE id_curso = ?");
    $stmt->bind_param("ii", $intentos, $curso_id);
    $stmt->execute();
    $stmt->close();
}

header("Location: preguntas.php?id=$curso_id&msg=intentos_guardados");
exit();