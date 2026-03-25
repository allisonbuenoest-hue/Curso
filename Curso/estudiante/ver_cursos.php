<?php
session_start();
require_once "../conexion.php";

if (!isset($_SESSION['id_usuario'])) {
    header("Location: ../login.php");
    exit();
}

$usuario_id = $_SESSION['id_usuario'];
$nombre_usuario = $_SESSION['nombre'] ?? 'Usuario';

$cursos_asignados = [];
$cursos_ids = [];  // Para rastrear IDs y evitar duplicados

// Obtener cursos asignados desde curso_estudiantes
$stmt = $conn->prepare("SELECT c.id_curso, c.titulo, c.descripcion FROM cursos c JOIN curso_estudiantes ce ON c.id_curso = ce.curso_id WHERE ce.id_usuario = ? ORDER BY c.titulo ASC");
$stmt->bind_param('i', $usuario_id);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) { 
    if (!in_array($row['id_curso'], $cursos_ids)) {
        $cursos_asignados[] = $row;
        $cursos_ids[] = $row['id_curso'];
    }
}
$stmt->close();

// También obtener cursos donde ha realizado evaluaciones (resultados)
$stmt2 = $conn->prepare("SELECT DISTINCT c.id_curso, c.titulo, c.descripcion FROM cursos c JOIN resultados r ON c.id_curso = r.curso_id WHERE r.usuario_id = ? ORDER BY c.titulo ASC");
$stmt2->bind_param('i', $usuario_id);
$stmt2->execute();
$result2 = $stmt2->get_result();
while ($row = $result2->fetch_assoc()) { 
    if (!in_array($row['id_curso'], $cursos_ids)) {
        $cursos_asignados[] = $row;
        $cursos_ids[] = $row['id_curso'];
    }
}
$stmt2->close();

// Ordenar alfabéticamente
usort($cursos_asignados, function($a, $b) {
    return strcmp($a['titulo'], $b['titulo']);
});
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mis Cursos | RiAlto</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Space+Mono:wght@400&family=Syne:wght@600;700;800&display=swap" rel="stylesheet">

    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        :root {
            --ink:   #0a0a0a;
            --paper: #ffffff;
            --mid:   #888;
            --light: #e5e5e5;
        }

        body {
            background: var(--paper);
            font-family: 'Space Mono', monospace;
            color: var(--ink);
            min-height: 100vh;
        }

        /* ── TOPBAR ─────────────────────────────────────── */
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
            color: var(--paper);
            text-decoration: none;
        }
        .topbar-logo span { color: #888; }

        .nav-buttons { display: flex; gap: 10px; }
        .nav-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 9px 20px;
            background: transparent;
            border: 2px solid rgba(255,255,255,0.3);
            color: var(--paper);
            font-family: 'Space Mono', monospace;
            font-size: .65rem;
            font-weight: 400;
            text-decoration: none;
            text-transform: uppercase;
            letter-spacing: .1em;
            transition: background .2s, border-color .2s;
        }
        .nav-btn:hover { background: rgba(255,255,255,0.1); border-color: rgba(255,255,255,0.6); }

        /* ── HERO ────────────────────────────────────────── */
        .hero {
            padding: 72px 56px 52px;
            border-bottom: 2px solid var(--light);
        }
        .hero-eyebrow {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: .65rem;
            font-weight: 400;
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
        .hero h1 em { font-style: normal; color: var(--mid); }
        .hero-meta {
            font-size: .75rem;
            color: var(--mid);
            margin-top: 18px;
        }
        .hero-meta strong { color: var(--ink); }

        /* ── STATS BAR ───────────────────────────────────── */
        .stats-bar {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            border-bottom: 2px solid var(--light);
        }
        .stat-cell {
            padding: 36px 56px;
            border-right: 2px solid var(--light);
            animation: fadeUp .5s ease backwards;
        }
        .stat-cell:nth-child(1) { animation-delay: .1s; }
        .stat-cell:nth-child(2) { animation-delay: .2s; border-right: none; }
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
            font-weight: 400;
            text-transform: uppercase;
            letter-spacing: .15em;
            color: var(--mid);
            margin-top: 10px;
            display: block;
        }

        /* ── CONTENT ─────────────────────────────────────── */
        .content { padding: 56px 56px 100px; }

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

        /* ── GRID DE CURSOS ──────────────────────────────── */
        .grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
            gap: 0;
            border: 2px solid var(--light);
        }

        .card {
            border-right: 2px solid var(--light);
            border-bottom: 2px solid var(--light);
            padding: 32px;
            display: flex;
            flex-direction: column;
            cursor: pointer;
            text-decoration: none;
            color: inherit;
            transition: background .15s;
            position: relative;
            overflow: hidden;
            animation: rowIn .4s ease backwards;
        }
        .card:hover { background: #fafafa; }

        /* número de índice esquina */
        .card-index {
            font-size: .55rem;
            font-weight: 400;
            color: var(--mid);
            letter-spacing: .1em;
            margin-bottom: 20px;
        }

        .card-title {
            font-family: 'Syne', sans-serif;
            font-size: 1.05rem;
            font-weight: 700;
            color: var(--ink);
            line-height: 1.3;
            margin-bottom: 12px;
            flex: 1;
        }

        .card-desc {
            font-size: .75rem;
            color: var(--mid);
            line-height: 1.7;
            margin-bottom: 28px;
            display: -webkit-box;
            -webkit-line-clamp: 3;
            -webkit-box-orient: vertical;
            overflow: hidden;
            flex-grow: 1;
        }

        .card-footer {
            padding-top: 20px;
            border-top: 2px solid var(--light);
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .card-label {
            font-size: .6rem;
            text-transform: uppercase;
            letter-spacing: .1em;
            color: var(--mid);
        }

        .btn-slides {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 9px 18px;
            background: var(--ink);
            color: var(--paper);
            border: 2px solid var(--ink);
            font-family: 'Space Mono', monospace;
            font-size: .6rem;
            font-weight: 400;
            text-decoration: none;
            text-transform: uppercase;
            letter-spacing: .08em;
            transition: background .2s, color .2s;
        }
        .btn-slides:hover { background: var(--paper); color: var(--ink); }

        /* ── EMPTY STATE ─────────────────────────────────── */
        .empty-state {
            padding: 80px 56px;
            text-align: center;
            border: 2px dashed var(--light);
        }
        .empty-icon { font-size: 2.5rem; color: var(--light); display: block; margin-bottom: 20px; }
        .empty-title {
            font-family: 'Syne', sans-serif;
            font-size: 1.2rem;
            font-weight: 700;
            margin-bottom: 10px;
        }
        .empty-sub { font-size: .75rem; color: var(--mid); margin-bottom: 28px; }
        .btn-primary {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 12px 24px;
            background: var(--ink);
            color: var(--paper);
            border: 2px solid var(--ink);
            text-decoration: none;
            font-size: .65rem;
            text-transform: uppercase;
            letter-spacing: .08em;
            transition: background .2s, color .2s;
        }
        .btn-primary:hover { background: transparent; color: var(--ink); }

        /* ── FOOTER ──────────────────────────────────────── */
        .page-footer {
            border-top: 2px solid var(--light);
            padding: 32px 56px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: var(--ink);
            color: var(--paper);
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
            color: #888;
            letter-spacing: .05em;
        }

        /* ── ANIMATIONS ──────────────────────────────────── */
        @keyframes rowIn {
            from { opacity: 0; transform: translateY(12px); }
            to   { opacity: 1; transform: translateY(0); }
        }
        @keyframes fadeUp {
            from { opacity: 0; transform: translateY(16px); }
            to   { opacity: 1; transform: translateY(0); }
        }

        /* ── RESPONSIVE ──────────────────────────────────── */
        @media (max-width: 900px) {
            .topbar, .hero, .stat-cell, .content, .page-footer { padding-left: 24px; padding-right: 24px; }
            .grid { grid-template-columns: 1fr; }
            .stats-bar { grid-template-columns: repeat(2, 1fr); }
        }
    </style>
</head>
<body>

<!-- TOPBAR -->
<header class="topbar">
    <a href="index.php" class="topbar-logo">Ri<span>Alto</span></a>
    <div class="nav-buttons">
        <a href="index.php" class="nav-btn">Panel</a>
        <a href="mis_resultados.php" class="nav-btn">Resultados</a>
    </div>
</header>

<!-- HERO -->
<section class="hero">
    <div class="hero-eyebrow">Formación académica</div>
    <h1>Cursos<br><em>Asignados</em></h1>
    <p class="hero-meta">Bienvenido, <strong><?php echo htmlspecialchars($nombre_usuario); ?></strong></p>
</section>

<!-- STATS BAR -->
<div class="stats-bar">
    <div class="stat-cell">
        <span class="stat-value" id="st-cursos">0</span>
        <span class="stat-key">Cursos asignados</span>
    </div>
    <div class="stat-cell">
        <span class="stat-value"><?php echo date('Y'); ?></span>
        <span class="stat-key">Año académico</span>
    </div>
</div>

<!-- CONTENT -->
<main class="content">
    <div class="section-header">
        <span class="section-title">Mis cursos</span>
        <span class="section-count"><?php echo count($cursos_asignados); ?> registro<?php echo count($cursos_asignados) !== 1 ? 's' : ''; ?></span>
    </div>

    <?php if (empty($cursos_asignados)): ?>
    <div class="empty-state">
        <span class="empty-icon">&#9645;</span>
        <div class="empty-title">Sin cursos asignados</div>
        <p class="empty-sub">Aún no tienes material disponible. Contacta a tu administrador.</p>
        <a href="index.php" class="btn-primary">← Volver al panel</a>
    </div>

    <?php else: ?>
    <div class="grid">
        <?php foreach ($cursos_asignados as $i => $c): ?>
        <div class="card"
             onclick="location.href='ver_curso.php?id=<?= $c['id_curso'] ?>'"
             style="animation-delay: <?= $i * 0.06 ?>s">

            <div class="card-index"><?= str_pad($i + 1, 2, '0', STR_PAD_LEFT) ?></div>

            <div class="card-title"><?= htmlspecialchars($c['titulo']) ?></div>

            <div class="card-desc">
                <?= htmlspecialchars($c['descripcion'] ?: 'Sin descripción disponible para este curso.') ?>
            </div>


        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</main>

<footer class="page-footer">
    <div class="brand">RiAlto</div>
    <div class="copy">&copy; <?php echo date('Y'); ?> RiAlto — Sistema de gestión educativa</div>
</footer>

<script>
function animateCount(id, end, duration) {
    const el = document.getElementById(id);
    if (!el || end === 0) { if (el) el.textContent = '0'; return; }
    let current = 0;
    const step = Math.ceil(duration / end);
    const timer = setInterval(() => {
        current++;
        el.textContent = current;
        if (current >= end) clearInterval(timer);
    }, step);
}
document.addEventListener('DOMContentLoaded', () => {
    animateCount('st-cursos', <?php echo count($cursos_asignados); ?>, 900);
});
</script>
</body>
</html>