<?php
require_once "../conexion.php";

$curso_id = $_POST['curso_id'];
$usuarios = $_POST['usuarios'];

foreach($usuarios as $u){
    // Verificar si el estudiante ya está asignado a este curso
    $stmt = $conn->prepare("SELECT 1 FROM curso_estudiantes WHERE curso_id = ? AND id_usuario = ? LIMIT 1");
    $stmt->bind_param("ii", $curso_id, $u);
    $stmt->execute();
    $resultado = $stmt->get_result();
    
    // Solo insertar si no está asignado ya
    if ($resultado->num_rows == 0) {
        $stmt_insert = $conn->prepare("INSERT INTO curso_estudiantes (curso_id, id_usuario) VALUES (?, ?)");
        $stmt_insert->bind_param("ii", $curso_id, $u);
        $stmt_insert->execute();
        $stmt_insert->close();
    }
    
    $stmt->close();
}

header("Location: cursos.php");
?>
