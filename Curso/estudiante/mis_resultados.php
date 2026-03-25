<?php
session_start();
require_once "../conexion.php";

if(!isset($_SESSION['id_usuario'])){
    header("Location: ../login.php");
    exit();
}

$nombre_usuario = isset($_SESSION['nombre']) ? $_SESSION['nombre'] : 'Estudiante';
$user_id = $_SESSION['id_usuario'];

$query = "SELECT r.puntaje, r.fecha, c.titulo 
          FROM resultados r 
          INNER JOIN cursos c ON r.curso_id = c.id_curso 
          WHERE r.usuario_id = ? 
          ORDER BY r.fecha DESC";

$stmt = $conn->prepare($query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$resultados = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mis Resultados | RiAlto</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Space+Mono:wght@400&family=Syne:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">

    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        :root {
            --ink:   #0a0a0a;
            --paper: #ffffff;
            --white: #ffffff;
            --rule:  #0a0a0a;
            --mid:   #888;
            --light: #e5e5e5;
        }

        html { scroll-behavior: smooth; }

        body {
            background: var(--paper);
            font-family: 'Space Mono', monospace;
            color: var(--ink);
            min-height: 100vh;
        }

        /* ── TOPBAR ────────────────────────────────────────── */
        .topbar {
            height: 68px;
            background: var(--ink);
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 56px;
            position: sticky;
            top: 0;
            z-index: 100;
        }
        .topbar-logo {
            font-family: 'Syne', sans-serif;
            font-weight: 700;
            font-size: 1.25rem;
            letter-spacing: .25em;
            text-transform: uppercase;
            color: var(--white);
            text-decoration: none;
        }
        .topbar-logo span { color: var(--mid); }

        .btn-back {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 22px;
            background: transparent;
            border: 2px solid var(--white);
            color: var(--white);
            font-family: 'Space Mono', monospace;
            font-size: .7rem;
            font-weight: 700;
            text-decoration: none;
            text-transform: uppercase;
            letter-spacing: .08em;
            transition: background .2s, color .2s;
        }
        .btn-back:hover { background: var(--white); color: var(--ink); }

        /* ── HERO ──────────────────────────────────────────── */
        .hero {
            padding: 72px 56px 52px;
            border-bottom: 2px solid var(--light);
            display: grid;
            grid-template-columns: 1fr auto;
            align-items: end;
            gap: 40px;
        }

        .hero-eyebrow {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: .65rem;
            font-weight: 700;
            letter-spacing: .15em;
            text-transform: uppercase;
            color: var(--mid);
            margin-bottom: 20px;
        }
        .hero-eyebrow::before {
            content: '';
            display: inline-block;
            width: 28px;
            height: 2px;
            background: var(--mid);
        }

        .hero h1 {
            font-family: 'Syne', sans-serif;
            font-weight: 700;
            font-size: clamp(2.4rem, 5vw, 4rem);
            line-height: 1;
            color: var(--ink);
            letter-spacing: -.02em;
        }
        .hero h1 em {
            font-style: normal;
            color: var(--mid);
        }

        .hero-meta {
            font-size: .75rem;
            color: var(--mid);
            margin-top: 18px;
            line-height: 1.6;
        }
        .hero-meta strong { color: var(--ink); }

        /* ── STATS ─────────────────────────────────────────── */
        .stats-bar {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            border-bottom: 2px solid var(--light);
        }
        .stat-cell {
            padding: 36px 56px;
            border-right: 2px solid var(--light);
            position: relative;
            overflow: hidden;
        }
        .stat-cell:last-child { border-right: none; }

        .stat-value {
            font-family: 'Syne', sans-serif;
            font-size: 3rem;
            font-weight: 700;
            color: var(--ink);
            line-height: 1;
            display: block;
        }
        .stat-key {
            font-size: .6rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .15em;
            color: var(--mid);
            margin-top: 10px;
            display: block;
        }

        /* ── CONTENT ───────────────────────────────────────── */
        .content {
            padding: 56px 56px 100px;
        }

        .section-header {
            display: flex;
            align-items: baseline;
            gap: 16px;
            margin-bottom: 36px;
        }
        .section-title {
            font-family: 'Syne', sans-serif;
            font-size: 1rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .1em;
        }
        .section-count {
            font-size: .65rem;
            color: var(--mid);
            letter-spacing: .08em;
        }

        /* ── EXAM CARDS ────────────────────────────────────── */
        .exam-list { display: grid; gap: 0; }

        .exam-row {
            display: grid;
            grid-template-columns: 48px 1fr repeat(3, 140px);
            align-items: center;
            border: 2px solid var(--light);
            border-bottom: none;
            padding: 0;
            transition: background .15s;
            position: relative;
        }
        .exam-row:last-child { border-bottom: 2px solid var(--light); }
        .exam-row:hover { background: var(--white); }

        /* index number */
        .exam-index {
            display: flex;
            align-items: center;
            justify-content: center;
            height: 100%;
            background: var(--ink);
            color: var(--white);
            font-size: .6rem;
            font-weight: 700;
            align-self: stretch;
            min-height: 80px;
        }

        .exam-title-cell {
            padding: 22px 24px;
            border-right: 2px solid var(--light);
        }
        .exam-title-text {
            font-family: 'Syne', sans-serif;
            font-size: .9rem;
            font-weight: 700;
            color: var(--ink);
            line-height: 1.3;
            margin-bottom: 4px;
        }
        .exam-ago {
            font-size: .6rem;
            color: var(--mid);
            text-transform: uppercase;
            letter-spacing: .07em;
        }

        .exam-cell {
            padding: 22px 20px;
            border-right: 2px solid var(--light);
        }
        .exam-cell:last-child { border-right: none; }

        .cell-label {
            font-size: .55rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .12em;
            color: var(--mid);
            margin-bottom: 6px;
        }
        .cell-value {
            font-family: 'Syne', sans-serif;
            font-size: 1.1rem;
            font-weight: 700;
            color: var(--ink);
            line-height: 1;
        }
        .cell-value small {
            font-size: .7rem;
            font-family: 'Space Mono', monospace;
            font-weight: 400;
        }

        /* status badge */
        .badge {
            display: inline-block;
            font-size: .6rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .1em;
            padding: 5px 12px;
            border: 2px solid var(--ink);
        }
        .badge-pass { background: var(--ink); color: var(--white); }
        .badge-fail { background: transparent; color: var(--ink); }

        /* ── EMPTY STATE ───────────────────────────────────── */
        .empty-state {
            padding: 80px 56px;
            text-align: center;
            border: 2px dashed var(--light);
        }
        .empty-icon { font-size: 3rem; color: var(--light); display: block; margin-bottom: 20px; }
        .empty-title {
            font-family: 'Syne', sans-serif;
            font-size: 1.2rem;
            font-weight: 700;
            margin-bottom: 10px;
        }
        .empty-sub { font-size: .8rem; color: var(--mid); margin-bottom: 28px; }
        .btn-primary {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 14px 28px;
            background: var(--ink);
            color: var(--white);
            border: 2px solid var(--ink);
            text-decoration: none;
            font-size: .7rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .08em;
            transition: background .2s, color .2s;
        }
        .btn-primary:hover { background: transparent; color: var(--ink); }

        /* ── FOOTER ────────────────────────────────────────── */
        .page-footer {
            border-top: 2px solid var(--light);
            padding: 32px 56px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: var(--ink);
            color: var(--white);
        }
        .page-footer .brand {
            font-family: 'Syne', sans-serif;
            font-size: .8rem;
            font-weight: 700;
            letter-spacing: .2em;
            text-transform: uppercase;
        }
        .page-footer .copy {
            font-size: .6rem;
            color: var(--mid);
            letter-spacing: .05em;
        }

        /* ── ANIMATIONS ────────────────────────────────────── */
        .exam-row {
            opacity: 0;
            animation: rowIn .4s ease forwards;
        }
        @keyframes rowIn {
            from { opacity: 0; transform: translateX(-12px); }
            to   { opacity: 1; transform: translateX(0); }
        }

        .stat-cell { animation: fadeUp .5s ease backwards; }
        .stat-cell:nth-child(1) { animation-delay: .1s; }
        .stat-cell:nth-child(2) { animation-delay: .2s; }
        .stat-cell:nth-child(3) { animation-delay: .3s; }
        @keyframes fadeUp {
            from { opacity: 0; transform: translateY(16px); }
            to   { opacity: 1; transform: translateY(0); }
        }

        /* ── RESPONSIVE ────────────────────────────────────── */
        @media (max-width: 900px) {
            .topbar, .hero, .stat-cell, .content, .page-footer {
                padding-left: 24px;
                padding-right: 24px;
            }
            .hero { grid-template-columns: 1fr; }
            .stats-bar { grid-template-columns: repeat(3, 1fr); }
            .exam-row {
                grid-template-columns: 40px 1fr;
                grid-template-rows: auto auto auto;
            }
            .exam-title-cell { grid-column: 2; border-right: none; }
            .exam-cell {
                grid-column: span 1;
                border-right: 2px solid var(--light);
                padding: 14px 16px;
            }
            .exam-cell:last-child { border-right: none; }
        }
    </style>
</head>
<body>

<!-- TOPBAR -->
<header class="topbar">
    <a href="index.php" class="topbar-logo">Ri<span>Alto</span></a>
    <a href="index.php" class="btn-back">
        <i class="bi bi-arrow-left"></i> Panel
    </a>
</header>

<!-- HERO -->
<section class="hero">
    <div>
        <div class="hero-eyebrow">Historial de evaluaciones</div>
        <h1>Mis<br><em>Resultados</em></h1>
        <p class="hero-meta">
            Registro académico de <strong><?php echo htmlspecialchars($nombre_usuario); ?></strong>
        </p>
    </div>
</section>

<?php
/* ── Calcular métricas ────────────────────────── */
$totalPuntaje   = 0;
$totalExamenes  = 0;
$totalAprobados = 0;
$rows           = [];

mysqli_data_seek($resultados, 0);
while ($r = $resultados->fetch_assoc()) {
    $esAprobado      = ($r['puntaje'] >= 70);
    $totalPuntaje   += $r['puntaje'];
    $totalExamenes++;
    if ($esAprobado) $totalAprobados++;
    $rows[] = $r;
}
$promedio = $totalExamenes > 0 ? round($totalPuntaje / $totalExamenes) : 0;
?>

<!-- STATS BAR -->
<div class="stats-bar">
    <div class="stat-cell">
        <span class="stat-value" id="st-total">0</span>
        <span class="stat-key">Exámenes rendidos</span>
    </div>
    <div class="stat-cell">
        <span class="stat-value" id="st-pass">0</span>
        <span class="stat-key">Acreditados</span>
    </div>
    <div class="stat-cell">
        <span class="stat-value" id="st-avg">0<small>%</small></span>
        <span class="stat-key">Promedio general</span>
    </div>
</div>

<!-- MAIN CONTENT -->
<main class="content">
    <div class="section-header">
        <span class="section-title">Historial completo</span>
        <span class="section-count"><?php echo $totalExamenes; ?> registro<?php echo $totalExamenes !== 1 ? 's' : ''; ?></span>
    </div>

    <?php if ($totalExamenes > 0): ?>
    <div class="exam-list">
        <?php
        $i = 1;
        foreach ($rows as $r):
            $esAprobado = ($r['puntaje'] >= 70);

            $fechaExamen = new DateTime($r['fecha']);
            $ahora       = new DateTime();
            $diff        = $ahora->diff($fechaExamen);
            if ($diff->days == 0 && $diff->h < 1)          $ago = 'Hace poco';
            elseif ($diff->days == 0)                       $ago = 'Hace ' . $diff->h . 'h';
            elseif ($diff->days == 1)                       $ago = 'Ayer';
            elseif ($diff->days < 7)                        $ago = 'Hace ' . $diff->days . ' días';
            else                                             $ago = 'Hace ' . ceil($diff->days / 7) . ' sem.';
        ?>
        <div class="exam-row" style="animation-delay: <?php echo ($i - 1) * 0.06; ?>s">
            <div class="exam-index"><?php echo str_pad($i, 2, '0', STR_PAD_LEFT); ?></div>

            <div class="exam-title-cell">
                <div class="exam-title-text"><?php echo htmlspecialchars($r['titulo']); ?></div>
                <div class="exam-ago"><?php echo $ago; ?></div>
            </div>

            <div class="exam-cell">
                <div class="cell-label">Puntaje</div>
                <div class="cell-value"><?php echo $r['puntaje']; ?><small>%</small></div>
            </div>

            <div class="exam-cell">
                <div class="cell-label">Estado</div>
                <div style="margin-top:4px">
                    <span class="badge <?php echo $esAprobado ? 'badge-pass' : 'badge-fail'; ?>">
                        <?php echo $esAprobado ? 'Aprobado' : 'Reprobado'; ?>
                    </span>
                </div>
            </div>

            <div class="exam-cell">
                <div class="cell-label">Fecha</div>
                <div class="cell-value" style="font-size:.85rem; font-family:'Space Mono',monospace; font-weight:700;">
                    <?php echo date("d/m/Y", strtotime($r['fecha'])); ?>
                </div>
            </div>
        </div>
        <?php $i++; endforeach; ?>
    </div>

    <?php else: ?>
    <div class="empty-state">
        <i class="bi bi-clipboard-x empty-icon"></i>
        <div class="empty-title">Sin evaluaciones aún</div>
        <p class="empty-sub">Completa exámenes en tus cursos para ver el historial aquí.</p>
        <a href="ver_cursos.php" class="btn-primary">
            <i class="bi bi-file-earmark-text"></i> Ir a mis cursos
        </a>
    </div>
    <?php endif; ?>
</main>

<footer class="page-footer">
    <div class="brand">RiAlto</div>
    <div class="copy">&copy; <?php echo date('Y'); ?> RiAlto — Sistema de gestión educativa</div>
</footer>

<!-- Animación de contadores -->
<script>
function animateCount(id, end, suffix, duration) {
    const el = document.getElementById(id);
    if (!el || end === 0) {
        if (el) el.innerHTML = '0' + (suffix ? '<small>' + suffix + '</small>' : '');
        return;
    }
    let start = 0;
    const step = Math.ceil(duration / end);
    const timer = setInterval(() => {
        start++;
        el.innerHTML = start + (suffix ? '<small>' + suffix + '</small>' : '');
        if (start >= end) clearInterval(timer);
    }, step);
}

document.addEventListener('DOMContentLoaded', () => {
    animateCount('st-total', <?php echo $totalExamenes; ?>,  '',  900);
    animateCount('st-pass',  <?php echo $totalAprobados; ?>, '',  1000);
    animateCount('st-avg',   <?php echo $promedio; ?>,       '%', 1100);
});
</script>
</body>
</html>