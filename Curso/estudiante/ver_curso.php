<?php
session_start();
require_once "../conexion.php"; 

if (!isset($_SESSION['id_usuario'])) { 
    header("Location: ../login.php"); 
    exit(); 
}

$id_curso = isset($_GET['id']) ? intval($_GET['id']) : 0;
$usuario = $_SESSION['id_usuario'];

// Obtener datos del curso
$stmt = $conn->prepare("SELECT * FROM cursos WHERE id_curso = ?");
$stmt->bind_param("i", $id_curso);
$stmt->execute();
$curso = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$curso) { 
    header("Location: ver_cursos.php"); 
    exit(); 
}

// Validar asignación
$stmt = $conn->prepare("SELECT 1 FROM curso_estudiantes WHERE id_usuario = ? AND curso_id = ? LIMIT 1");
$stmt->bind_param("ii", $usuario, $id_curso);
$stmt->execute();
$asignado = $stmt->get_result()->num_rows > 0;
$stmt->close();

if (!$asignado) {
    header("Location: ver_cursos.php");
    exit();
}

// Gestión de Intentos
$intentos_max = intval($curso['intentos'] ?? 1);
$stmt = $conn->prepare("SELECT COUNT(*) as total FROM resultados WHERE usuario_id = ? AND curso_id = ?");
$stmt->bind_param("ii", $usuario, $id_curso);
$stmt->execute();
$intentos_usados = $stmt->get_result()->fetch_assoc()['total'];
$stmt->close();
$intentos_restantes = $intentos_max - $intentos_usados;
$sin_intentos = $intentos_restantes <= 0;

// Obtener Diapositivas
$diapositivas = [];
$stmt = $conn->prepare("SELECT DISTINCT d.* FROM diapositivas d LEFT JOIN curso_diapositivas cd ON d.id_diapositiva = cd.diapositiva_id WHERE d.curso_id = ? OR cd.curso_id = ? ORDER BY COALESCE(cd.orden, d.orden) ASC");
$stmt->bind_param("ii", $id_curso, $id_curso);
$stmt->execute();
$res = $stmt->get_result();
while ($row = $res->fetch_assoc()) { $diapositivas[] = $row; }
$stmt->close();

// Obtener Preguntas para la evaluación
$preguntas = [];
if (!$sin_intentos) {
    $stmt = $conn->prepare("SELECT * FROM preguntas WHERE curso_id = ?");
    $stmt->bind_param("i", $id_curso);
    $stmt->execute();
    $res = $stmt->get_result();
    while ($row = $res->fetch_assoc()) { $preguntas[] = $row; }
    $stmt->close();
}

// Obtener Certificados del usuario para este curso
$certificados = [];
@$stmt = $conn->prepare("SELECT * FROM certificados WHERE usuario_id = ? AND curso_id = ? ORDER BY fecha DESC");
if ($stmt) {
    $stmt->bind_param("ii", $usuario, $id_curso);
    $stmt->execute();
    $res = $stmt->get_result();
    while ($row = $res->fetch_assoc()) {
        if (!isset($row['puntaje'])) $row['puntaje'] = 100;
        $certificados[] = $row;
    }
    $stmt->close();
}

// Si no hay certificados, verificar resultados aprobados (nota >= 70)
if (empty($certificados)) {
    $stmt_result = $conn->prepare("SELECT id_resultado, puntaje, fecha FROM resultados WHERE usuario_id = ? AND curso_id = ? AND puntaje >= 70 ORDER BY fecha DESC LIMIT 1");
    if ($stmt_result) {
        $stmt_result->bind_param("ii", $usuario, $id_curso);
        $stmt_result->execute();
        $res_result = $stmt_result->get_result();
        if ($res_result && $res_result->num_rows > 0) {
            $resultado = $res_result->fetch_assoc();
            $certificados[] = [
                'id_certificado' => 0,
                'puntaje' => isset($resultado['puntaje']) ? $resultado['puntaje'] : 0,
                'fecha' => $resultado['fecha'],
                'isPendiente' => true
            ];
        }
        $stmt_result->close();
    }
}

// Obtener la fecha de la última evaluación realizada
$ultima_evaluacion = null;
$stmt_ultima = $conn->prepare("SELECT fecha FROM resultados WHERE usuario_id = ? AND curso_id = ? ORDER BY fecha DESC LIMIT 1");
if ($stmt_ultima) {
    $stmt_ultima->bind_param("ii", $usuario, $id_curso);
    $stmt_ultima->execute();
    $res_ultima = $stmt_ultima->get_result();
    if ($res_ultima && $res_ultima->num_rows > 0) {
        $ultima_evaluacion = $res_ultima->fetch_assoc()['fecha'];
    }
    $stmt_ultima->close();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($curso['titulo']) ?> | RiAlto</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: #ffffff;
            color: #000000;
            min-height: 100vh;
            overflow-x: hidden;
        }

        /* Efectos de fondo minimalistas */
        .bg-effects {
            position: fixed;
            inset: 0;
            z-index: 0;
            pointer-events: none;
        }

        .grid-pattern {
            position: absolute;
            inset: 0;
            background-image: 
                linear-gradient(to right, rgba(0, 0, 0, 0.03) 1px, transparent 1px),
                linear-gradient(to bottom, rgba(0, 0, 0, 0.03) 1px, transparent 1px);
            background-size: 60px 60px;
        }

        /* Navbar */
        .navbar {
            position: sticky;
            top: 0;
            z-index: 100;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-bottom: 2px solid #000000;
        }

        .navbar-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 1.5rem 2rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .navbar-brand {
            display: flex;
            align-items: center;
            gap: 1rem;
            text-decoration: none;
            color: #000000;
            transition: transform 0.3s;
        }

        .navbar-brand:hover {
            transform: translateX(-4px);
        }

        .logo-symbol {
            width: 42px;
            height: 42px;
            background: #000000;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 900;
            color: #ffffff;
            font-size: 1.2rem;
        }

        .logo-text h1 {
            font-size: 1.5rem;
            font-weight: 900;
            letter-spacing: -0.05em;
            margin: 0;
            color: #000000;
        }

        .nav-buttons {
            display: flex;
            gap: 0.75rem;
        }

        .nav-btn {
            padding: 0.7rem 1.3rem;
            background: #ffffff;
            border: 1.5px solid #e5e5e5;
            border-radius: 8px;
            color: #000000;
            text-decoration: none;
            font-size: 0.875rem;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            transition: all 0.3s;
        }

        .nav-btn:hover {
            background: #fafafa;
            border-color: #000000;
            transform: translateY(-2px);
        }

        /* Container principal */
        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 4rem 2rem;
            position: relative;
            z-index: 1;
        }

        /* Header del curso */
        .course-header {
            margin-bottom: 4rem;
            padding: 3rem;
            background: #ffffff;
            border: 2px solid #000000;
            border-radius: 0;
            box-shadow: 8px 8px 0 #000000;
        }

        .course-header h1 {
            font-size: 3.5rem;
            font-weight: 900;
            letter-spacing: -2px;
            margin-bottom: 2rem;
            color: #000000;
            line-height: 1.1;
        }

        .meta-group {
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
            margin-bottom: 2rem;
        }

        .meta-badge {
            background: #ffffff;
            border: 1.5px solid #e5e5e5;
            padding: 0.7rem 1.3rem;
            border-radius: 50px;
            font-size: 0.9rem;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 0.6rem;
            color: #000000;
        }

        .meta-badge.danger {
            border-color: #ef4444;
            color: #ef4444;
        }

        /* Secciones */
        .section-title {
            font-size: 2rem;
            font-weight: 900;
            margin: 3rem 0 2rem;
            display: flex;
            align-items: center;
            gap: 1rem;
            color: #000000;
            padding-bottom: 1rem;
            border-bottom: 3px solid #000000;
        }

        /* Grid de slides */
        .slides-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
            gap: 1.5rem;
        }

        .slide-card {
            background: #ffffff;
            border: 2px solid #000000;
            border-radius: 0;
            padding: 2rem;
            text-decoration: none;
            color: #000000;
            display: flex;
            justify-content: space-between;
            align-items: center;
            transition: all 0.3s;
            position: relative;
        }

        .slide-card:hover {
            background: #fafafa;
            transform: translate(-4px, -4px);
            box-shadow: 6px 6px 0 #000000;
        }

        .slide-info span {
            font-size: 0.75rem;
            font-weight: 800;
            color: #666666;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .slide-info h3 {
            font-size: 1.15rem;
            margin-top: 0.5rem;
            color: #000000;
            font-weight: 700;
        }

        .action-circle {
            width: 50px;
            height: 50px;
            background: #000000;
            color: #ffffff;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.3rem;
            transition: all 0.3s;
        }

        .slide-card:hover .action-circle {
            transform: scale(1.15);
        }

        /* Botones principales */
        .btn-primary {
            background: #000000;
            color: #ffffff;
            padding: 1.2rem 2.5rem;
            border-radius: 0;
            font-weight: 800;
            font-size: 1rem;
            border: 2px solid #000000;
            cursor: pointer;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 0.8rem;
            text-decoration: none;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .btn-primary:hover {
            background: #ffffff;
            color: #000000;
            transform: translate(-3px, -3px);
            box-shadow: 5px 5px 0 #000000;
        }

        .btn-primary.accent {
            background: #ffffff;
            color: #000000;
            border: 2px solid #000000;
        }

        .btn-primary.accent:hover {
            background: #000000;
            color: #ffffff;
        }

        /* Evaluación */
        .evaluation-trigger-box {
            text-align: center;
            padding: 5rem 0;
            border: 3px dashed #000000;
            margin: 3rem 0;
        }

        .question-card {
            background: #ffffff;
            border: 2px solid #000000;
            border-radius: 0;
            padding: 2.5rem;
            margin-bottom: 2rem;
        }

        .question-card h3 {
            color: #000000;
            font-size: 1.3rem;
            line-height: 1.6;
            font-weight: 700;
        }

        .option-label {
            display: block;
            padding: 1.2rem 1.5rem;
            background: #ffffff;
            border: 1.5px solid #e5e5e5;
            border-radius: 0;
            margin-bottom: 1rem;
            cursor: pointer;
            transition: all 0.3s;
            color: #000000;
            font-weight: 500;
        }

        .option-label:hover {
            background: #fafafa;
            border-color: #000000;
        }

        input[type="radio"] {
            display: none;
        }

        input[type="radio"]:checked + .option-label {
            background: #000000;
            color: #ffffff;
            font-weight: 700;
            border-color: #000000;
        }

        /* Certificados */
        .cert-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 2rem;
        }

        .cert-card {
            background: #ffffff;
            border: 3px solid #000000;
            border-radius: 0;
            padding: 2.5rem 2rem;
            text-decoration: none;
            color: #000000;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
            transition: all 0.3s;
            position: relative;
            cursor: pointer;
        }

        .cert-card:hover {
            transform: translate(-4px, -4px);
            box-shadow: 8px 8px 0 #000000;
        }

        .cert-icon {
            font-size: 4rem;
            margin-bottom: 1.5rem;
            color: #000000;
            transition: transform 0.3s;
        }

        .cert-card:hover .cert-icon {
            transform: scale(1.1) rotate(-5deg);
        }

        .cert-title {
            font-size: 1.4rem;
            font-weight: 900;
            margin-bottom: 0.5rem;
            color: #000000;
        }

        .cert-date {
            font-size: 0.9rem;
            color: #666666;
            margin-bottom: 1.5rem;
        }

        .cert-score {
            font-size: 0.9rem;
            margin: 1rem 0;
            padding: 0.7rem 1.2rem;
            background: #000000;
            color: #ffffff;
            border-radius: 50px;
            font-weight: 700;
        }

        .cert-btn {
            background: #000000;
            color: #ffffff;
            padding: 0.9rem 1.8rem;
            border-radius: 0;
            border: 2px solid #000000;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 0.6rem;
            text-decoration: none;
            text-transform: uppercase;
            font-size: 0.85rem;
            letter-spacing: 0.5px;
        }

        .cert-btn:hover {
            background: #ffffff;
            color: #000000;
        }

        /* Empty state */
        .empty-state {
            text-align: center;
            padding: 6rem 2rem;
            border: 2px dashed #cccccc;
            border-radius: 0;
            background: #fafafa;
        }

        .empty-state i {
            font-size: 3rem;
            color: #cccccc;
            margin-bottom: 1rem;
        }

        .empty-state h3 {
            color: #000000;
            margin-bottom: 0.5rem;
            font-weight: 700;
        }

        .empty-state p {
            color: #666666;
        }

        /* Alert box */
        .alert-box {
            text-align: center;
            padding: 4rem 2rem;
            border: 3px solid #ef4444;
            border-radius: 0;
            margin-bottom: 4rem;
            background: #ffffff;
        }

        .alert-box i {
            font-size: 3rem;
            color: #ef4444;
            display: block;
            margin-bottom: 1.5rem;
        }

        .alert-box h2 {
            color: #000000;
            margin-bottom: 1rem;
            font-weight: 900;
        }

        .alert-box p {
            color: #666666;
            margin-bottom: 2rem;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .navbar-container {
                padding: 1rem 1.5rem;
            }

            .container {
                padding: 2rem 1.5rem;
            }

            .course-header {
                padding: 2rem;
                box-shadow: 4px 4px 0 #000000;
            }

            .course-header h1 {
                font-size: 2.2rem;
            }

            .slides-grid {
                grid-template-columns: 1fr;
            }

            .cert-grid {
                grid-template-columns: 1fr;
            }

            .meta-group {
                flex-direction: column;
            }

            .nav-buttons {
                flex-wrap: wrap;
            }

            .slide-card:hover {
                transform: translate(-2px, -2px);
                box-shadow: 4px 4px 0 #000000;
            }
        }

        /* Scrollbar minimalista */
        ::-webkit-scrollbar {
            width: 12px;
        }

        ::-webkit-scrollbar-track {
            background: #f5f5f5;
        }

        ::-webkit-scrollbar-thumb {
            background: #cccccc;
            border-radius: 0;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: #000000;
        }
    </style>
</head>
<body>
    <div class="bg-effects">
        <div class="grid-pattern"></div>
    </div>

    <nav class="navbar">
        <div class="navbar-container">
            <a href="ver_cursos.php" class="navbar-brand">
                <div class="logo-symbol">R</div>
                <div class="logo-text"><h1>RIALTO</h1></div>
            </a>
            <div class="nav-buttons">
                <a href="ver_cursos.php" class="nav-btn">
                    <i class="bi bi-arrow-left"></i> Volver
                </a>
                <a href="mis_resultados.php" class="nav-btn">
                    <i class="bi bi-bar-chart"></i> Resultados
                </a>
            </div>
        </div>
    </nav>

    <div class="container">
        <header class="course-header">
            <h1><?= htmlspecialchars($curso['titulo']) ?></h1>
            <div class="meta-group">
                <div class="meta-badge">
                    <i class="bi bi-clock"></i>
                    <?= htmlspecialchars($curso['tiempo'] ?: 'N/A') ?>
                </div>
                <div class="meta-badge <?= $sin_intentos ? 'danger' : '' ?>">
                    <i class="bi bi-arrow-repeat"></i>
                    <?= $intentos_restantes ?> intentos restantes
                </div>
                <div class="meta-badge">
                    <i class="bi bi-layers"></i>
                    <?= count($diapositivas) ?> Diapositivas
                </div>
                <?php if ($ultima_evaluacion): ?>
                <div class="meta-badge">
                    <i class="bi bi-calendar-check"></i>
                    Evaluación: <?= date('d/m/Y', strtotime($ultima_evaluacion)) ?>
                </div>
                <?php endif; ?>
            </div>
            <a href="ver_diapositivas.php?curso=<?= $id_curso ?>" class="btn-primary">
                <i class="bi bi-play-circle-fill"></i> Ver Presentación
            </a>
        </header>

        <?php if ($sin_intentos): ?>
            <div class="alert-box">
                <i class="bi bi-exclamation-triangle-fill"></i>
                <h2>Has Agotado tus Intentos</h2>
                <p>No puedes realizar más evaluaciones en este curso.</p>
                <a href="ver_cursos.php" class="btn-primary">
                    <i class="bi bi-arrow-left"></i> Explorar otros cursos
                </a>
            </div>
            
            <?php if (!empty($certificados)): ?>
                <h2 class="section-title">
                    <i class="bi bi-award"></i> Tus Certificados
                </h2>
                <div class="cert-grid">
                    <?php foreach ($certificados as $cert): ?>
                        <div class="cert-card" <?= !isset($cert['isPendiente']) || !$cert['isPendiente'] ? "onclick=\"window.location.href='certificado.php?id=".$cert['id_certificado']."'\"" : "" ?>>
                            <div class="cert-icon"><i class="bi bi-award-fill"></i></div>
                            <div class="cert-title">Certificado de Logro</div>
                            <div class="cert-date">
                                <i class="bi bi-calendar-check"></i>
                                <?= date('d/m/Y', strtotime($cert['fecha'])) ?>
                            </div>
                            <div class="cert-score">
                                Nota: <?= number_format(isset($cert['puntaje']) ? $cert['puntaje'] : 0, 1) ?>%
                            </div>
                            <?php if (isset($cert['isPendiente']) && $cert['isPendiente']): ?>
                                <button class="cert-btn" style="opacity:0.6;" disabled>
                                    <i class="bi bi-hourglass-split"></i> Generando...
                                </button>
                            <?php else: ?>
                                <a href="certificado.php?id=<?= $cert['id_certificado'] ?>" class="cert-btn">
                                    <i class="bi bi-file-earmark-pdf"></i> Ver Certificado
                                </a>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        <?php else: ?>
            
            <?php if (!empty($diapositivas)): ?>
                <h2 class="section-title">
                    <i class="bi bi-grid-3x3-gap"></i> Material de Estudio
                </h2>
                <div class="slides-grid">
                    <?php foreach ($diapositivas as $index => $d): ?>
                        <a href="ver_diapositivas.php?curso=<?= $id_curso ?>&slide=<?= $index ?>" class="slide-card">
                            <div class="slide-info">
                                <span>Diapositiva <?= $index + 1 ?></span>
                                <h3><?= htmlspecialchars($d['titulo'] ?: 'Sin título') ?></h3>
                            </div>
                            <div class="action-circle">
                                <i class="bi bi-chevron-right"></i>
                            </div>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <?php if (empty($preguntas)): ?>
                <div class="empty-state" style="margin-top: 4rem;">
                    <i class="bi bi-chat-left-dots"></i>
                    <h3>Sin evaluación activa</h3>
                    <p>Este curso es informativo y no tiene examen final por ahora.</p>
                </div>
            <?php else: ?>
                <div id="eval-trigger-section" class="evaluation-trigger-box">
                    <button class="btn-primary" onclick="document.getElementById('exam-form').style.display='block'; this.parentElement.style.display='none'; window.scrollTo({top: document.getElementById('exam-form').offsetTop - 100, behavior: 'smooth'});">
                        <i class="bi bi-lightning-charge-fill"></i> Iniciar Evaluación Final
                    </button>
                </div>

                <div id="exam-form" style="display: none; max-width: 900px; margin: 4rem auto 0;">
                    <h2 class="section-title">
                        <i class="bi bi-pencil-square"></i> Evaluación del Curso
                    </h2>
                    <form action="calificar.php" method="POST">
                        <input type="hidden" name="curso_id" value="<?= $id_curso ?>">
                        
                        <?php foreach ($preguntas as $idx => $p): 
                            $stmt_op = $conn->prepare("SELECT * FROM opciones WHERE pregunta_id = ?");
                            $stmt_op->bind_param("i", $p['id_pregunta']);
                            $stmt_op->execute();
                            $opciones = $stmt_op->get_result();
                            $stmt_op->close();
                        ?>
                            <div class="question-card">
                                <span style="font-size: 0.75rem; font-weight: 800; color: #666666; text-transform: uppercase; letter-spacing: 1px;">
                                    PREGUNTA <?= $idx + 1 ?>
                                </span>
                                <h3 style="margin: 1rem 0 2rem;">
                                    <?= htmlspecialchars($p['pregunta']) ?>
                                </h3>
                                
                                <div class="options-container">
                                    <?php while ($o = $opciones->fetch_assoc()): ?>
                                        <label>
                                            <input type="radio" name="pregunta_<?= $p['id_pregunta'] ?>" value="<?= $o['id_opcion'] ?>" required>
                                            <span class="option-label">
                                                <?= htmlspecialchars($o['opcion']) ?>
                                            </span>
                                        </label>
                                    <?php endwhile; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>

                        <div style="text-align: center; padding-bottom: 5rem;">
                            <button type="submit" class="btn-primary">
                                Enviar y Calificar
                                <i class="bi bi-send-fill"></i>
                            </button>
                        </div>
                    </form>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</body>
</html>