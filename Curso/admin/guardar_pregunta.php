<?php
require_once "../conexion.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: cursos.php");
    exit();
}

$curso_id = intval($_POST['curso_id']);
$pregunta = trim($_POST['pregunta'] ?? '');
$puntaje  = intval($_POST['puntaje'] ?? 10);
$respuesta = intval($_POST['respuesta_correcta'] ?? 1);

if (!$curso_id || !$pregunta) {
    header("Location: preguntas.php?id=$curso_id&error=datos_vacios");
    exit();
}

// Guardar pregunta con puntaje (sin intentos — eso va en el curso)
$stmt = $conn->prepare("INSERT INTO preguntas (curso_id, pregunta, puntaje) VALUES (?, ?, ?)");
$stmt->bind_param("isi", $curso_id, $pregunta, $puntaje);
$stmt->execute();
$pregunta_id = $conn->insert_id;
$stmt->close();

// Guardar opciones
$stmt_op = $conn->prepare("INSERT INTO opciones (pregunta_id, opcion, correcta) VALUES (?, ?, ?)");
for ($i = 1; $i <= 4; $i++) {
    $op = trim($_POST["opcion$i"] ?? '');
    if ($op !== '') {
        $correcta = ($respuesta === $i) ? 1 : 0;
        $stmt_op->bind_param("isi", $pregunta_id, $op, $correcta);
        $stmt_op->execute();
    }
}
$stmt_op->close();

header("Location: preguntas.php?id=$curso_id");
exit();