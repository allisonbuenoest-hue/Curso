<?php
require_once "../conexion.php";

if (!$_POST) {
    header("Location: crear_curso.php");
    exit();
}

$titulo      = trim($_POST['titulo']      ?? '');
$descripcion = trim($_POST['descripcion'] ?? '');
$autor       = intval($_POST['autor']     ?? 0);
$tiempo      = trim($_POST['tiempo']      ?? '');
$slides_json = trim($_POST['slides_json'] ?? '[]');

// Crear curso (sin puntaje)
$stmt = $conn->prepare("INSERT INTO cursos(titulo, descripcion, autor_id, tiempo) VALUES (?, ?, ?, ?)");
$stmt->bind_param("ssis", $titulo, $descripcion, $autor, $tiempo);
$stmt->execute();
$curso_id = $stmt->insert_id;
$stmt->close();

// Asignar trabajadores
if (isset($_POST['estudiantes']) && is_array($_POST['estudiantes'])) {
    $stmt = $conn->prepare("INSERT INTO curso_estudiantes(curso_id, id_usuario) VALUES (?, ?)");
    foreach ($_POST['estudiantes'] as $uid) {
        $uid = intval($uid);
        $stmt->bind_param("ii", $curso_id, $uid);
        $stmt->execute();
    }
    $stmt->close();
}

// Guardar diapositivas si existen
$slides = json_decode($slides_json, true);
if (is_array($slides) && count($slides) > 0) {

    // Verificar que existan columnas posiciones/estilos
    $conn->query("ALTER TABLE diapositivas ADD COLUMN IF NOT EXISTS posiciones TEXT NULL");
    $conn->query("ALTER TABLE diapositivas ADD COLUMN IF NOT EXISTS estilos TEXT NULL");

    $stmt = $conn->prepare(
        "INSERT INTO diapositivas (curso_id, titulo, contenido, color_fondo, color_texto, orden)
         VALUES (?, ?, ?, ?, ?, ?)"
    );

    foreach ($slides as $orden => $s) {
        $titulo_s      = trim($s['titulo']      ?? '');
        $contenido_s   = trim($s['contenido']   ?? '');
        $color_fondo_s = trim($s['color_fondo'] ?? '#ffffff');
        $color_texto_s = trim($s['color_texto'] ?? '#1a1a2e');
        $orden_num     = $orden + 1;

        $stmt->bind_param("issssi",
            $curso_id,
            $titulo_s,
            $contenido_s,
            $color_fondo_s,
            $color_texto_s,
            $orden_num
        );
        $stmt->execute();
    }
    $stmt->close();
}

// Redirigir según el botón que se presionó
$accion = trim($_POST['accion'] ?? 'guardar');

if ($accion === 'crear') {
    header("Location: preguntas.php?id=" . $curso_id);
} else {
    header("Location: cursos.php");
}
exit();
