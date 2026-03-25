<?php
session_start();
require_once "../conexion.php";

if (!isset($_SESSION['id_usuario'])) {
    header("Location: ../login.php");
    exit();
}

$usuario  = $_SESSION['id_usuario'];
$curso_id = isset($_POST['curso_id']) ? intval($_POST['curso_id']) : 0;

if (!isset($_POST['curso_id']) || count($_POST) <= 1) {
    header("Location: ver_diapositivas.php?error=examen_vacio");
    exit();
}

// ── Calificar ──
$correctas = 0;
$total     = 0;
$respuestas_usuario = [];

// Obtener preguntas del curso
$stmt_preguntas = $conn->prepare("SELECT id_pregunta, pregunta FROM preguntas WHERE curso_id = ? ORDER BY id_pregunta");
$stmt_preguntas->bind_param("i", $curso_id);
$stmt_preguntas->execute();
$result_preguntas = $stmt_preguntas->get_result();
$preguntas_list = [];
while ($p = $result_preguntas->fetch_assoc()) {
    $preguntas_list[] = $p;
}
$stmt_preguntas->close();

// Procesar respuestas
$stmt_check = $conn->prepare("SELECT correcta FROM opciones WHERE id_opcion = ?");
$stmt_opciones = $conn->prepare("SELECT id_opcion, opcion, correcta FROM opciones WHERE pregunta_id = ? ORDER BY id_opcion");

foreach ($preguntas_list as $pregunta) {
    $preg_id = $pregunta['id_pregunta'];
    $total++;
    
    $respuesta_id = isset($_POST["pregunta_$preg_id"]) ? intval($_POST["pregunta_$preg_id"]) : 0;
    
    $stmt_check->bind_param("i", $respuesta_id);
    $stmt_check->execute();
    $res = $stmt_check->get_result();
    
    $correcta = false;
    if ($res && $res->num_rows > 0) {
        $r = $res->fetch_assoc();
        if (intval($r['correcta']) === 1) {
            $correctas++;
            $correcta = true;
        }
    }
    
    // Obtener opciones para mostrar feedback
    $stmt_opciones->bind_param("i", $preg_id);
    $stmt_opciones->execute();
    $result_opciones = $stmt_opciones->get_result();
    $opciones_preg = [];
    while ($op = $result_opciones->fetch_assoc()) {
        $opciones_preg[] = $op;
    }
    
    $respuestas_usuario[] = [
        'pregunta' => $pregunta['pregunta'],
        'respuesta_id' => $respuesta_id,
        'es_correcta' => $correcta,
        'opciones' => $opciones_preg
    ];
}
$stmt_check->close();
$stmt_opciones->close();

$nota     = ($total > 0) ? ($correctas / $total) * 100 : 0;
$aprobado = $nota >= 70;

// ── Guardar resultado ──
$stmt_save = $conn->prepare("INSERT INTO resultados(usuario_id, curso_id, puntaje, fecha) VALUES(?,?,?,NOW())");
$stmt_save->bind_param("iid", $usuario, $curso_id, $nota);
$stmt_save->execute();
$stmt_save->close();

// Obtener la fecha del resultado recién guardado
$stmt_fecha = $conn->prepare("SELECT fecha FROM resultados WHERE usuario_id = ? AND curso_id = ? ORDER BY fecha DESC LIMIT 1");
$stmt_fecha->bind_param("ii", $usuario, $curso_id);
$stmt_fecha->execute();
$result_fecha = $stmt_fecha->get_result();
$fecha_evaluacion = $result_fecha->fetch_assoc()['fecha'] ?? date('Y-m-d H:i:s');
$stmt_fecha->close();

// ── Generar certificado si aprobó ──
$cert_id = null;
if ($aprobado) {
    // Verificar si ya tiene certificado
    $chk = $conn->prepare("SELECT id_certificado FROM certificados WHERE usuario_id=? AND curso_id=?");
    $chk->bind_param("ii", $usuario, $curso_id);
    $chk->execute();
    $existe = $chk->get_result()->num_rows > 0;
    $chk->close();

    if (!$existe) {
        // Generar código único
        $codigo = strtoupper(substr(md5(uniqid($usuario.$curso_id, true)), 0, 10));

        $ins = $conn->prepare("INSERT INTO certificados(usuario_id, curso_id, nota, fecha, codigo) VALUES(?,?,?,NOW(),?)");
        $ins->bind_param("iids", $usuario, $curso_id, $nota, $codigo);
        $ins->execute();
        $cert_id = $conn->insert_id;
        $ins->close();
    } else {
        $sel = $conn->prepare("SELECT id_certificado FROM certificados WHERE usuario_id=? AND curso_id=?");
        $sel->bind_param("ii", $usuario, $curso_id);
        $sel->execute();
        $cert_id = $sel->get_result()->fetch_assoc()['id_certificado'];
        $sel->close();
    }
}

// ── Obtener nombre del curso para la vista ──
$cur = $conn->query("SELECT titulo FROM cursos WHERE id_curso=$curso_id");
$titulo_curso = $cur->fetch_assoc()['titulo'] ?? '';
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Resultado | RiAlto</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800;900&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0;}
body{
    background:#f5f5f5;font-family:'Inter',sans-serif;
    display:flex;align-items:center;justify-content:center;
    min-height:100vh;padding:40px 20px;
}

.result-card{
    width:100%;max-width:480px;background:#fff;
    border:2px solid #000;padding:48px 40px;text-align:center;
    position:relative;
}
.result-card::after{
    content:'';position:absolute;top:8px;left:8px;right:-8px;bottom:-8px;
    background:#000;z-index:-1;
}

.result-tag{
    font-size:.6rem;font-weight:800;letter-spacing:.18em;
    text-transform:uppercase;color:#888;margin-bottom:20px;
    display:block;
}
.course-name{
    font-size:.85rem;font-weight:700;color:#333;
    margin-bottom:24px;padding:10px 16px;
    background:#f9f9f9;border:1px solid #eee;
    display:inline-block;
}

.score{
    font-size:5.5rem;font-weight:900;line-height:1;
    letter-spacing:-.04em;color:#000;margin:16px 0;
}

.status-badge{
    display:inline-block;padding:8px 28px;
    border:2px solid #000;font-weight:800;
    text-transform:uppercase;font-size:.78rem;
    margin-bottom:24px;letter-spacing:.06em;
}
.aprobado{background:#000;color:#fff;}
.reprobado{background:#dc2626;color:#fff;border-color:#991b1b;}

.stats{font-size:.82rem;color:#666;margin-bottom:32px;line-height:1.7;}
.stats b{color:#000;}

.divider{height:1px;background:#eee;margin:28px 0;}

/* Botones */
.btn-cert{
    display:flex;align-items:center;justify-content:center;gap:8px;
    width:100%;padding:14px;
    background:#000;color:#fff;
    border:2px solid #000;font-size:.74rem;font-weight:700;
    text-transform:uppercase;letter-spacing:.06em;
    text-decoration:none;transition:.15s;margin-bottom:10px;
}
.btn-cert:hover{background:#333;color:#fff;}
.btn-cert.outline{background:#fff;color:#000;}
.btn-cert.outline:hover{background:#f0f0f0;}

.retry-note{font-size:.7rem;color:#bbb;margin-top:14px;}
</style>
</head>
<body>

<div class="result-card">
    <span class="result-tag">Evaluación Finalizada</span>
    <div class="course-name"><?= htmlspecialchars($titulo_curso) ?></div>

    <div class="score"><?= round($nota) ?>%</div>

    <div class="status-badge <?= $aprobado ? 'aprobado' : 'reprobado' ?>">
        <?= $aprobado ? 'Aprobado' : 'Reprobado' ?>
    </div>

    <p class="stats">
        Respondiste correctamente <b><?= $correctas ?></b>
        de <b><?= $total ?></b> preguntas.
    </p>

    <p class="stats" style="font-size:.8rem;color:#333;margin-bottom:20px;margin-top:10px;font-weight:500;">
        <i class="bi bi-calendar-check"></i> Evaluación realizada: <b><?= date('d/m/Y \a \l\a\s H:i', strtotime($fecha_evaluacion)) ?></b>
    </p>

    <div class="divider"></div>

    <?php if ($aprobado && $cert_id): ?>
        <a href="certificado.php?id=<?= $cert_id ?>" class="btn-cert">
            <i class="bi bi-award"></i> Ver mi Certificado
        </a>
        <a href="certificado.php?id=<?= $cert_id ?>&pdf=1" class="btn-cert outline">
            <i class="bi bi-download"></i> Descargar PDF
        </a>
    <?php else: ?>
        <div style="background:#fee2e2;border:2px solid #dc2626;border-radius:12px;padding:20px;margin-bottom:20px;">
            <p style="font-size:.85rem;color:#7f1d1d;margin:0;line-height:1.6;">
                <i class="bi bi-exclamation-triangle-fill" style="margin-right:8px;"></i>
                <b>No has aprobado esta evaluación.</b><br>
                Necesitas al menos <b>70%</b> para aprobar.<br>
                <span style="font-size:.75rem;margin-top:8px;display:block;">Puntaje obtenido: <b><?= round($nota) ?>%</b></span>
            </p>
        </div>
        <a href="ver_curso.php?id=<?= $curso_id ?>" class="btn-cert outline">
            <i class="bi bi-arrow-counterclockwise"></i> Reintentar Examen
        </a>
    <?php endif; ?>

    <a href="index.php" class="btn-cert outline" style="margin-top:6px;">
        <i class="bi bi-house"></i> Volver al Panel
    </a>

    <?php if (!$aprobado): ?>
    <div style="background:#fee2e2;border:1px solid #dc2626;border-radius:8px;padding:12px;margin-top:16px;text-align:center;font-size:.72rem;color:#991b1b;font-weight:600;">
        <i class="bi bi-info-circle"></i> Mínimo aprobatorio: <b>70%</b>
    </div>
    <?php endif; ?>
</div>

<!-- ────────── SECCIÓN DE FEEDBACK ────────── -->
<div style="max-width:900px;margin:60px auto;padding:0 20px;">
    <div style="background:#fff;border:2px solid #000;padding:40px;">
        <h2 style="font-size:1.4rem;font-weight:800;margin-bottom:8px;color:#000;">
            <i class="bi bi-file-text"></i> Revisión de Respuestas
        </h2>
        <p style="color:#666;font-size:.85rem;margin-bottom:32px;">
            Aquí puedes ver cuáles respuestas fueron correctas y cuáles necesitan mejora.
        </p>

        <div style="display:grid;gap:24px;">
            <?php foreach ($respuestas_usuario as $idx => $respuesta): ?>
            <div style="
                border-left:4px solid <?= $respuesta['es_correcta'] ? '#16a34a' : '#dc2626' ?>;
                padding:20px;
                background:<?= $respuesta['es_correcta'] ? '#f0fdf4' : '#fef2f2' ?>;
                border-radius:6px;
            ">
                <!-- Pregunta -->
                <div style="margin-bottom:16px;">
                    <span style="
                        display:inline-block;
                        font-size:.68rem;
                        font-weight:700;
                        text-transform:uppercase;
                        letter-spacing:.06em;
                        color:#666;
                        margin-bottom:8px;
                    ">Pregunta <?= $idx + 1 ?></span>
                    <p style="font-weight:700;color:#000;font-size:.95rem;line-height:1.5;">
                        <?= htmlspecialchars($respuesta['pregunta']) ?>
                    </p>
                </div>

                <!-- Respuesta del Estudiante -->
                <div style="margin-bottom:16px;">
                    <div style="display:flex;align-items:center;gap:10px;margin-bottom:8px;">
                        <span style="font-size:.68rem;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:#666;">
                            Tu respuesta
                        </span>
                        <?php if ($respuesta['es_correcta']): ?>
                            <span style="color:#16a34a;font-weight:800;font-size:.9rem;">
                                <i class="bi bi-check-circle-fill"></i> Correcta
                            </span>
                        <?php else: ?>
                            <span style="color:#dc2626;font-weight:800;font-size:.9rem;">
                                <i class="bi bi-x-circle-fill"></i> Incorrecta
                            </span>
                        <?php endif; ?>
                    </div>

                    <div style="display:grid;gap:8px;">
                        <?php foreach ($respuesta['opciones'] as $opcion): ?>
                            <?php 
                                $es_respuesta_usuario = $opcion['id_opcion'] == $respuesta['respuesta_id'];
                                $es_correcta_opcion = $opcion['correcta'] == 1;
                                
                                $bg_color = '#fff';
                                $border_color = '#e5e7eb';
                                $text_color = '#000';
                                $icon = '';
                                
                                if ($respuesta['respuesta_id'] == 0) {
                                    // No respondió
                                    if ($es_correcta_opcion) {
                                        $bg_color = '#dbeafe';
                                        $border_color = '#3b82f6';
                                        $icon = '<i class="bi bi-lightbulb" style="color:#3b82f6;"></i>';
                                    }
                                } else {
                                    if ($es_respuesta_usuario && $es_correcta_opcion) {
                                        $bg_color = '#dcfce7';
                                        $border_color = '#16a34a';
                                        $icon = '<i class="bi bi-check-circle" style="color:#16a34a;"></i>';
                                    } elseif ($es_respuesta_usuario && !$es_correcta_opcion) {
                                        $bg_color = '#fee2e2';
                                        $border_color = '#dc2626';
                                        $icon = '<i class="bi bi-x-circle" style="color:#dc2626;"></i>';
                                    } elseif (!$es_respuesta_usuario && $es_correcta_opcion) {
                                        $bg_color = '#dbeafe';
                                        $border_color = '#3b82f6';
                                        $icon = '<i class="bi bi-lightbulb" style="color:#3b82f6;"></i>';
                                    }
                                }
                            ?>
                            <div style="
                                background:<?= $bg_color ?>;
                                border:1px solid <?= $border_color ?>;
                                border-radius:6px;
                                padding:12px;
                                display:flex;
                                align-items:center;
                                gap:12px;
                                font-size:.85rem;
                            ">
                                <span style="flex-shrink:0;font-size:1.1rem;">
                                    <?= $icon ?>
                                </span>
                                <span style="flex:1;color:#000;font-weight:500;">
                                    <?= htmlspecialchars($opcion['opcion']) ?>
                                </span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Explicación si no respondió correctamente -->
                <?php if (!$respuesta['es_correcta'] && $respuesta['respuesta_id'] != 0): ?>
                <div style="
                    background:#eff6ff;
                    border-left:3px solid #3b82f6;
                    padding:12px;
                    border-radius:4px;
                    margin-top:12px;
                    font-size:.8rem;
                    color:#1e40af;
                ">
                    <strong>💡 Respuesta correcta:</strong> Revisa la opción marcada en azul.
                </div>
                <?php elseif ($respuesta['respuesta_id'] == 0): ?>
                <div style="
                    background:#eff6ff;
                    border-left:3px solid #3b82f6;
                    padding:12px;
                    border-radius:4px;
                    margin-top:12px;
                    font-size:.8rem;
                    color:#1e40af;
                ">
                    <strong>⚠️ No respondiste:</strong> La respuesta correcta está marcada en azul.
                </div>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
        </div>

        <div style="margin-top:32px;padding-top:24px;border-top:1px solid #eee;text-align:center;">
            <a href="ver_curso.php?id=<?= $curso_id ?>" style="
                display:inline-block;
                padding:12px 32px;
                background:#000;
                color:#fff;
                border:2px solid #000;
                border-radius:6px;
                text-decoration:none;
                font-weight:700;
                font-size:.8rem;
                text-transform:uppercase;
                letter-spacing:.06em;
                transition:.15s;
            ">
                <i class="bi bi-arrow-counterclockwise"></i> Volver al Curso
            </a>
        </div>
    </div>
</div>

</body>
</html>