<?php
require_once "../conexion.php";

// Eliminar duplicados de curso_estudiantes, manteniendo solo el primer registro
$sql = "DELETE FROM curso_estudiantes 
        WHERE id NOT IN (
            SELECT MIN(id) FROM (
                SELECT id FROM curso_estudiantes
            ) AS temp
            GROUP BY curso_id, id_usuario
        )";

if ($conn->query($sql) === TRUE) {
    echo "✓ Duplicados eliminados correctamente.<br>";
    echo "Registros eliminados: " . $conn->affected_rows . "<br>";
    echo "<a href='cursos.php'>Volver a Cursos</a>";
} else {
    echo "Error al limpiar duplicados: " . $conn->error;
}
?>
