<?php
/**
 * guardar_diapositiva.php v2
 * Siempre responde JSON válido, sin warnings de PHP en la salida.
 */

// ── Silenciar TODOS los errores PHP para no romper el JSON ──
ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
error_reporting(0);

// ── Buffer para capturar cualquier output accidental ──
ob_start();

require_once "../conexion.php";

// ── Limpiar cualquier output que haya salido antes del header ──
ob_clean();
header('Content-Type: application/json; charset=utf-8');

// ── Hooks para forzar JSON aun con error fatal ──
set_error_handler(function($errno, $errstr, $errfile, $errline) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => "Error interno ($errno): $errstr en $errfile:$errline"]);
    exit;
});
set_exception_handler(function($ex) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => 'Excepción no capturada: '. $ex->getMessage()]);
    exit;
});
register_shutdown_function(function() {
    $err = error_get_last();
    if ($err && in_array($err['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR])) {
        http_response_code(500);
        echo json_encode(['ok' => false, 'msg' => "Fatal: {$err['message']} en {$err['file']}:{$err['line']}"]);
    }
});

// Convierte valores tipo “8M” en bytes
function parseSize($size) {
    if (is_numeric($size)) return (int)$size;
    $unit = strtolower(substr($size, -1));
    $value = (int)$size;
    switch ($unit) {
        case 'g': return $value * 1024 * 1024 * 1024;
        case 'm': return $value * 1024 * 1024;
        case 'k': return $value * 1024;
        default:  return $value;
    }
}

// Detecta fallo de POST por post_max_size y responde JSON
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postMax = parseSize(ini_get('post_max_size'));
    if (!empty($_SERVER['CONTENT_LENGTH']) && (int)$_SERVER['CONTENT_LENGTH'] > $postMax) {
        resp(false, ['msg' => 'Tamaño de carga excede post_max_size ('.ini_get('post_max_size').')']);
    }
}

// ── Función de respuesta segura ──
function resp($ok, $data = []) {
    echo json_encode(array_merge(['ok' => $ok], $data));
    exit;
}

function uploadErrorMsg($code) {
    switch ($code) {
        case UPLOAD_ERR_INI_SIZE: return 'El archivo excede upload_max_filesize en el servidor';
        case UPLOAD_ERR_FORM_SIZE: return 'El archivo excede MAX_FILE_SIZE en el formulario';
        case UPLOAD_ERR_PARTIAL: return 'El archivo se subió parcialmente';
        case UPLOAD_ERR_NO_FILE: return 'No se seleccionó ningún archivo';
        case UPLOAD_ERR_NO_TMP_DIR: return 'Falta carpeta temporal en servidor';
        case UPLOAD_ERR_CANT_WRITE: return 'Error al escribir archivo en disco';
        case UPLOAD_ERR_EXTENSION: return 'Carga detenida por extensión de PHP';
        default: return 'Error de subida desconocido';
    }
}

// ── Verificar conexión ──
if (!isset($conn) || $conn->connect_error) {
    resp(false, ['msg' => 'Error de conexión a la base de datos']);
}

$accion = trim($_POST['accion'] ?? 'guardar');

/* ════════════════════════════════════
   GUARDAR diapositiva existente
════════════════════════════════════ */
if ($accion === 'guardar') {

    $id          = intval($_POST['id_diapositiva'] ?? 0);
    $curso_id    = isset($_POST['curso_id']) ? intval($_POST['curso_id']) : 0;
    $titulo      = trim($_POST['titulo']            ?? '');
    $contenido   = trim($_POST['contenido']         ?? '');
    $color_fondo = trim($_POST['color_fondo']       ?? '#ffffff');
    $color_texto = trim($_POST['color_texto']       ?? '#1a1a2e');
    $link_url    = trim($_POST['link_url']          ?? '');
    if ($link_url && !filter_var($link_url, FILTER_VALIDATE_URL)) {
        resp(false, ['msg' => 'URL de enlace no válida']);
    }
    $posiciones  = trim($_POST['posiciones']        ?? '');
    $estilos     = trim($_POST['estilos']           ?? '');
    $html        = trim($_POST['html'] ?? '');

    // Tamaño máximo dinámico basado en php.ini (y tope de seguridad)
    $upload_max   = parseSize(ini_get('upload_max_filesize'));
    $post_max     = parseSize(ini_get('post_max_size'));
    $memory_limit = parseSize(ini_get('memory_limit'));
    $server_max   = min($upload_max, $post_max, $memory_limit);
    $max_image_size = min(15 * 1024 * 1024, $server_max);
    $max_video_size = min(500 * 1024 * 1024, $server_max);

    if (!$id) resp(false, ['msg' => 'ID de diapositiva inválido (id=' . $id . ')']);

    // Validar JSON opcionales
    if ($posiciones && json_decode($posiciones) === null) $posiciones = '';
    if ($estilos    && json_decode($estilos)    === null) $estilos    = '';
    if (!$html) $html = '';

    // Imagen opcional
    $imagen_sql   = '';
    $imagen_param = '';

    // Video opcional
    $video_sql   = '';
    $video_param = '';

    if (!empty($_FILES['imagen']['name'])) {
        if ($_FILES['imagen']['error'] !== UPLOAD_ERR_OK) {
            resp(false, ['msg' => 'Error al subir imagen: ' . uploadErrorMsg($_FILES['imagen']['error'])]);
        }

        if ($_FILES['imagen']['size'] > $max_image_size) {
            resp(false, ['msg' => 'Imagen demasiado grande. Máx 10 MB.']);
        }

        $allowed = ['image/jpeg','image/png','image/gif','image/webp'];
        $mime    = mime_content_type($_FILES['imagen']['tmp_name']);

        if (!in_array($mime, $allowed)) resp(false, ['msg' => 'Tipo de imagen no permitido: ' . $mime]);

        $ext      = strtolower(pathinfo($_FILES['imagen']['name'], PATHINFO_EXTENSION));
        $filename = 'slide_' . $id . '_' . time() . '.' . $ext;
        $destino  = '../uploads/' . $filename;

        if (!is_dir('../uploads')) mkdir('../uploads', 0755, true);
        if (!move_uploaded_file($_FILES['imagen']['tmp_name'], $destino))
            resp(false, ['msg' => 'Error al subir imagen']);

        // Borrar imagen antigua
        $old = $conn->query("SELECT imagen FROM diapositivas WHERE id_diapositiva = $id")->fetch_assoc();
        if (!empty($old['imagen'])) {
            $oldruta = '../uploads/' . $old['imagen'];
            if (file_exists($oldruta)) unlink($oldruta);
        }

        $imagen_sql   = ', imagen = ?';
        $imagen_param = $filename;
    }

    if (!empty($_FILES['video']['name'])) {
        if ($_FILES['video']['error'] !== UPLOAD_ERR_OK) {
            resp(false, ['msg' => 'Error al subir video: ' . uploadErrorMsg($_FILES['video']['error'])]);
        }

        if ($_FILES['video']['size'] > $max_video_size) {
            $mb = round($max_video_size / (1024*1024));
            resp(false, ['msg' => "Video demasiado grande. Máx ${mb} MB (según upload_max_filesize/post_max_size/memory_limit)."]);
        }

        $allowed = ['video/mp4','video/webm','video/ogg'];
        $mime    = mime_content_type($_FILES['video']['tmp_name']);

        if (!in_array($mime, $allowed)) {
            $ext = strtolower(pathinfo($_FILES['video']['name'], PATHINFO_EXTENSION));
            if (!in_array($ext, ['mp4','webm','ogg'])) {
                resp(false, ['msg' => 'Tipo de video no permitido: ' . $mime]);
            }
        }

        $ext      = strtolower(pathinfo($_FILES['video']['name'], PATHINFO_EXTENSION));
        $filename = 'slide_' . $id . '_' . time() . '.' . $ext;
        $destino  = '../uploads/' . $filename;

        if (!is_dir('../uploads')) mkdir('../uploads', 0755, true);
        if (!move_uploaded_file($_FILES['video']['tmp_name'], $destino))
            resp(false, ['msg' => 'Error al subir video']);

        // Borrar video antiguo
        $old = $conn->query("SELECT video FROM diapositivas WHERE id_diapositiva = $id")->fetch_assoc();
        if (!empty($old['video'])) {
            $oldruta = '../uploads/' . $old['video'];
            if (file_exists($oldruta)) unlink($oldruta);
        }

        $video_sql   = ', video = ?';
        $video_param = $filename;
    }

    // Detectar columnas opcionales (por si no se ejecutó el ALTER)
    $has_pos = $conn->query("SHOW COLUMNS FROM diapositivas LIKE 'posiciones'")->num_rows > 0;
    $has_est = $conn->query("SHOW COLUMNS FROM diapositivas LIKE 'estilos'")->num_rows > 0;
    $has_vid = $conn->query("SHOW COLUMNS FROM diapositivas LIKE 'video'")->num_rows > 0;
    $has_link = $conn->query("SHOW COLUMNS FROM diapositivas LIKE 'link_url'")->num_rows > 0;

    // Si no existen, crearlas automáticamente
    if (!$has_pos)  { $conn->query("ALTER TABLE diapositivas ADD COLUMN posiciones TEXT NULL"); $has_pos = !$conn->error; }
    if (!$has_est)  { $conn->query("ALTER TABLE diapositivas ADD COLUMN estilos    TEXT NULL"); $has_est = !$conn->error; }
    if (!$has_vid)  { $conn->query("ALTER TABLE diapositivas ADD COLUMN video VARCHAR(255) NULL"); $has_vid = !$conn->error; }
    if (!$has_link) { $conn->query("ALTER TABLE diapositivas ADD COLUMN link_url VARCHAR(255) NULL"); $has_link = !$conn->error; }

    $pos_sql  = $has_pos  ? ', posiciones = ?' : '';
    $est_sql  = $has_est  ? ', estilos    = ?' : '';
    $html_sql = ', html       = ?';
    $link_sql = $has_link ? ', link_url   = ?' : '';

    $sql = "UPDATE diapositivas
            SET titulo=?, contenido=?, color_fondo=?, color_texto=?
                {$imagen_sql}{$video_sql}{$link_sql}{$pos_sql}{$est_sql}{$html_sql}
            WHERE id_diapositiva=?";

    $stmt = $conn->prepare($sql);
    if (!$stmt) resp(false, ['msg' => 'Error prepare: ' . $conn->error]);

    $types  = 'ssss';
    $params = [$titulo, $contenido, $color_fondo, $color_texto];

    if ($imagen_param) { $types .= 's'; $params[] = $imagen_param; }
    if ($video_param)  { $types .= 's'; $params[] = $video_param;  }
    if ($has_link)     { $types .= 's'; $params[] = $link_url;   }
    if ($has_pos)      { $types .= 's'; $params[] = $posiciones;   }
    if ($has_est)      { $types .= 's'; $params[] = $estilos;      }
    $types .= 's';
    $params[] = $html;

    $types .= 'i';
    $params[] = $id;

    $stmt->bind_param($types, ...$params);

    if ($stmt->execute()) {
        $affected = $stmt->affected_rows;
        $stmt->close();
        // affected_rows puede ser 0 si los datos no cambiaron — igual es OK
        resp(true, ['id' => $id, 'affected' => $affected]);
    } else {
        $err = $stmt->error;
        $stmt->close();
        resp(false, ['msg' => 'Error execute: ' . $err]);
    }
}

/* ════════════════════════════════════
   NUEVA diapositiva
════════════════════════════════════ */
if ($accion === 'nueva') {

    $curso_id  = isset($_POST['curso_id']) ? intval($_POST['curso_id']) : 0;
    $titulo    = trim($_POST['titulo']      ?? '');
    $contenido = trim($_POST['contenido']   ?? '');

    if (!$titulo)   resp(false, ['msg' => 'título requerido']);

    // Mantener 0 para slides globales, no NULL, y permitir filtrado uniforme
    $curso_id_val = $curso_id > 0 ? $curso_id : 0;

    // Orden máximo por curso (0 = libre)
    $r = $conn->query("SELECT COALESCE(MAX(orden),0)+1 AS o FROM diapositivas WHERE curso_id=$curso_id_val");
    if (!$r) resp(false, ['msg' => 'Error al calcular orden: ' . $conn->error]);
    $orden = (int) ($r->fetch_assoc()['o'] ?? 1);

    $stmt = $conn->prepare(
        "INSERT INTO diapositivas (curso_id, titulo, contenido, color_fondo, color_texto, orden)
         VALUES (?, ?, ?, '#ffffff', '#1a1a2e', ?)"
    );
    if (!$stmt) resp(false, ['msg' => 'Error prepare: ' . $conn->error]);

    $stmt->bind_param('issi', $curso_id_val, $titulo, $contenido, $orden);

    if ($stmt->execute()) {
        $newId = $conn->insert_id;
        $stmt->close();
        resp(true, ['id' => $newId]);
    } else {
        $err = $stmt->error;
        $stmt->close();
        resp(false, ['msg' => 'Error insert: ' . $err]);
    }
}

/* ════════════════════════════════════
   ELIMINAR diapositiva
════════════════════════════════════ */
if ($accion === 'eliminar') {

    $id = intval($_POST['id'] ?? 0);
    if (!$id) resp(false, ['msg' => 'ID inválido']);

    // Borrar imagen del disco si existe
    $r = $conn->query("SELECT imagen, video FROM diapositivas WHERE id_diapositiva=$id");
    if ($r) {
        $row = $r->fetch_assoc();
        if (!empty($row['imagen'])) {
            $ruta = '../uploads/' . $row['imagen'];
            if (file_exists($ruta)) unlink($ruta);
        }
        if (!empty($row['video'])) {
            $ruta = '../uploads/' . $row['video'];
            if (file_exists($ruta)) unlink($ruta);
        }
    }

    $stmt = $conn->prepare("DELETE FROM diapositivas WHERE id_diapositiva=?");
    if (!$stmt) resp(false, ['msg' => 'Error prepare: ' . $conn->error]);

    $stmt->bind_param('i', $id);

    if ($stmt->execute()) {
        $stmt->close();
        resp(true, ['deleted' => $id]);
    } else {
        $err = $stmt->error;
        $stmt->close();
        resp(false, ['msg' => 'Error delete: ' . $err]);
    }
}

/* ════════════════════════════════════
   ORDENAR diapositivas
════════════════════════════════════ */
if ($accion === 'ordenar' || isset($_POST['orden'])) {

    $orden = $_POST['orden'] ?? [];
    if (!is_array($orden)) resp(false, ['msg' => 'orden debe ser array']);

    $stmt = $conn->prepare("UPDATE diapositivas SET orden=? WHERE id_diapositiva=?");
    if (!$stmt) resp(false, ['msg' => $conn->error]);

    foreach ($orden as $pos => $slideId) {
        $o = $pos + 1;
        $s = intval($slideId);
        $stmt->bind_param('ii', $o, $s);
        $stmt->execute();
    }
    $stmt->close();
    resp(true);
}

resp(false, ['msg' => 'Acción no reconocida: ' . htmlspecialchars($accion)]);