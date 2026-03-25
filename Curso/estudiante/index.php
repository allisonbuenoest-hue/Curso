<?php
session_start();
require_once "../conexion.php";

if(!isset($_SESSION['id_usuario'])){
    header("Location: ../login.php");
    exit();
}

$usuario_id = $_SESSION['id_usuario'];
$nombre_usuario = $_SESSION['nombre'] ?? 'Usuario';

// Obtener cuenta de cursos asignados
$stmt_cursos = $conn->prepare("SELECT COUNT(*) as total FROM curso_estudiantes WHERE id_usuario = ?");
$stmt_cursos->bind_param('i', $usuario_id);
$stmt_cursos->execute();
$total_cursos = $stmt_cursos->get_result()->fetch_assoc()['total'];
$stmt_cursos->close();

// Obtener cuenta de resultados (evaluaciones completadas)
$stmt_resultados = $conn->prepare("SELECT COUNT(*) as total FROM resultados WHERE usuario_id = ?");
$stmt_resultados->bind_param('i', $usuario_id);
$stmt_resultados->execute();
$total_resultados = $stmt_resultados->get_result()->fetch_assoc()['total'];
$stmt_resultados->close();

// Obtener puntuación promedio
$stmt_promedio = $conn->prepare("SELECT AVG(puntaje) as promedio FROM resultados WHERE usuario_id = ?");
$stmt_promedio->bind_param('i', $usuario_id);
$stmt_promedio->execute();
$promedio_row = $stmt_promedio->get_result()->fetch_assoc();
$promedio = $promedio_row['promedio'] ? round($promedio_row['promedio'], 1) : 0;
$stmt_promedio->close();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel | RiAlto</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800;900&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            background: #000000;
            color: #ffffff;
            min-height: 100vh;
            overflow-x: hidden;
            position: relative;
        }

        /* Efectos de fondo dramáticos */
        .bg-effects {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: 0;
            overflow: hidden;
        }

        .grid-pattern {
            position: absolute;
            inset: 0;
            background-image: 
                linear-gradient(to right, rgba(255,255,255,0.03) 1px, transparent 1px),
                linear-gradient(to bottom, rgba(255,255,255,0.03) 1px, transparent 1px);
            background-size: 80px 80px;
            animation: gridMove 20s linear infinite;
        }

        @keyframes gridMove {
            0% { transform: translate(0, 0); }
            100% { transform: translate(80px, 80px); }
        }

        .spotlight {
            position: absolute;
            border-radius: 50%;
            filter: blur(150px);
            opacity: 0.15;
            animation: pulse 8s ease-in-out infinite;
        }

        .spotlight-1 {
            top: -10%;
            right: -5%;
            width: 800px;
            height: 800px;
            background: radial-gradient(circle, #ffffff 0%, transparent 70%);
            animation-delay: 0s;
        }

        .spotlight-2 {
            bottom: -10%;
            left: -5%;
            width: 700px;
            height: 700px;
            background: radial-gradient(circle, #ffffff 0%, transparent 70%);
            animation-delay: -4s;
        }

        .spotlight-3 {
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            width: 600px;
            height: 600px;
            background: radial-gradient(circle, #ffffff 0%, transparent 70%);
            animation-delay: -2s;
        }

        @keyframes pulse {
            0%, 100% { opacity: 0.05; transform: scale(1); }
            50% { opacity: 0.15; transform: scale(1.1); }
        }

        .noise-overlay {
            position: absolute;
            inset: 0;
            background-image: url("data:image/svg+xml,%3Csvg viewBox='0 0 400 400' xmlns='http://www.w3.org/2000/svg'%3E%3Cfilter id='noiseFilter'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='0.9' numOctaves='3' stitchTiles='stitch'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23noiseFilter)'/%3E%3C/svg%3E");
            opacity: 0.03;
            pointer-events: none;
        }

        .content-wrapper {
            position: relative;
            z-index: 1;
        }

        /* Navbar */
        .navbar {
            position: sticky;
            top: 0;
            z-index: 50;
            background: rgba(0, 0, 0, 0.85);
            backdrop-filter: blur(30px);
            -webkit-backdrop-filter: blur(30px);
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
            animation: slideDown 0.8s cubic-bezier(0.16, 1, 0.3, 1);
        }

        @keyframes slideDown {
            from { transform: translateY(-100px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }

        .navbar-container {
            max-width: 1600px;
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
            transition: transform 0.4s cubic-bezier(0.16, 1, 0.3, 1);
            cursor: pointer;
        }

        .navbar-brand:hover {
            transform: scale(1.05);
        }

        .logo-container {
            position: relative;
            width: 56px;
            height: 56px;
        }

        .logo-icon {
            width: 56px;
            height: 56px;
            background: linear-gradient(135deg, #ffffff 0%, #e0e0e0 100%);
            border-radius: 18px;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 10px 40px rgba(255, 255, 255, 0.1);
            transition: all 0.4s;
        }

        .navbar-brand:hover .logo-icon {
            box-shadow: 0 15px 50px rgba(255, 255, 255, 0.2);
            transform: rotate(-5deg);
        }

        .logo-icon-inner {
            width: 28px;
            height: 28px;
            border: 3px solid #000000;
            border-radius: 10px;
        }

        .logo-text h1 {
            font-size: 1.75rem;
            font-weight: 900;
            letter-spacing: -0.05em;
            background: linear-gradient(135deg, #ffffff 0%, #a0a0a0 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .logo-text p {
            font-size: 10px;
            font-weight: 700;
            letter-spacing: 0.3em;
            color: rgba(255, 255, 255, 0.4);
        }

        .navbar-right {
            display: flex;
            align-items: center;
            gap: 1.25rem;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 0.875rem;
            padding: 0.75rem 1.5rem;
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 100px;
            transition: all 0.3s;
            animation: fadeInRight 0.8s cubic-bezier(0.16, 1, 0.3, 1) 0.2s both;
        }

        .user-info:hover {
            background: rgba(255, 255, 255, 0.08);
            border-color: rgba(255, 255, 255, 0.2);
        }

        @keyframes fadeInRight {
            from { transform: translateX(30px); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }

        .user-avatar {
            width: 36px;
            height: 36px;
            background: linear-gradient(135deg, #ffffff 0%, #e0e0e0 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #000000;
            font-size: 14px;
            font-weight: 700;
        }

        .user-name {
            font-size: 0.9375rem;
            font-weight: 600;
            color: #ffffff;
        }

        .btn-logout {
            display: flex;
            align-items: center;
            gap: 0.625rem;
            padding: 0.75rem 1.75rem;
            background: #ffffff;
            color: #000000;
            border: none;
            border-radius: 100px;
            font-weight: 700;
            font-size: 0.9375rem;
            cursor: pointer;
            text-decoration: none;
            transition: all 0.4s cubic-bezier(0.16, 1, 0.3, 1);
            box-shadow: 0 4px 20px rgba(255, 255, 255, 0.2);
        }

        .btn-logout:hover {
            transform: translateY(-2px) scale(1.05);
            box-shadow: 0 8px 30px rgba(255, 255, 255, 0.3);
        }

        .btn-logout:active {
            transform: translateY(0) scale(0.98);
        }

        /* Hero Section */
        .hero-section {
            max-width: 1600px;
            margin: 0 auto;
            padding: 5rem 2rem 4rem;
            text-align: left;
            animation: fadeInUp 1s cubic-bezier(0.16, 1, 0.3, 1) 0.3s both;
        }

        @keyframes fadeInUp {
            from { transform: translateY(50px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }

        .hero-title {
            font-size: 3.5rem;
            font-weight: 900;
            letter-spacing: -0.05em;
            line-height: 1.1;
            margin-bottom: 1rem;
        }

        .hero-title .greeting {
            color: #ffffff;
        }

        .hero-title .username {
            background: linear-gradient(135deg, #ffffff 0%, #808080 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .hero-subtitle {
            font-size: 1.125rem;
            color: rgba(255, 255, 255, 0.5);
            font-weight: 400;
        }

        /* Main Cards */
        .cards-container {
            max-width: 1600px;
            margin: 0 auto;
            padding: 0 2rem 8rem;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(500px, 1fr));
            gap: 2rem;
        }

        .dashboard-card {
            background: rgba(255, 255, 255, 0.02);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 28px;
            padding: 2.5rem;
            position: relative;
            overflow: hidden;
            cursor: pointer;
            text-decoration: none;
            color: inherit;
            display: block;
            transition: all 0.6s cubic-bezier(0.16, 1, 0.3, 1);
            animation: cardFadeIn 0.8s cubic-bezier(0.16, 1, 0.3, 1) both;
        }

        .dashboard-card:nth-child(1) { animation-delay: 0.6s; }
        .dashboard-card:nth-child(2) { animation-delay: 0.75s; }

        @keyframes cardFadeIn {
            from { transform: translateY(60px) scale(0.95); opacity: 0; }
            to { transform: translateY(0) scale(1); opacity: 1; }
        }

        .dashboard-card::before {
            content: '';
            position: absolute;
            inset: 0;
            background: radial-gradient(circle at top right, rgba(255, 255, 255, 0.08) 0%, transparent 60%);
            opacity: 0;
            transition: opacity 0.6s;
        }

        .dashboard-card:hover {
            transform: translateY(-12px) scale(1.02);
            border-color: rgba(255, 255, 255, 0.2);
            box-shadow: 0 30px 80px rgba(0, 0, 0, 0.5);
        }

        .dashboard-card:hover::before {
            opacity: 1;
        }

        .card-glow {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 2px;
            background: linear-gradient(90deg, transparent, #ffffff, transparent);
            opacity: 0;
            transform: translateX(-100%);
            transition: all 0.8s;
        }

        .dashboard-card:hover .card-glow {
            opacity: 0.5;
            transform: translateX(100%);
        }

        .card-content {
            position: relative;
            z-index: 1;
        }

        .card-icon {
            width: 70px;
            height: 70px;
            background: linear-gradient(135deg, #ffffff 0%, #e0e0e0 100%);
            border-radius: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #000000;
            margin-bottom: 1.75rem;
            transition: all 0.5s cubic-bezier(0.16, 1, 0.3, 1);
            box-shadow: 0 10px 40px rgba(255, 255, 255, 0.15);
        }

        .dashboard-card:hover .card-icon {
            transform: scale(1.1) rotate(-5deg);
            box-shadow: 0 20px 60px rgba(255, 255, 255, 0.25);
        }

        .card-title {
            font-size: 2rem;
            font-weight: 900;
            letter-spacing: -0.03em;
            margin-bottom: 0.75rem;
            line-height: 1.1;
        }

        .card-description {
            color: rgba(255, 255, 255, 0.6);
            font-size: 1rem;
            margin-bottom: 2rem;
            line-height: 1.6;
        }

        .card-stats {
            display: flex;
            flex-direction: column;
            gap: 0.875rem;
            margin-bottom: 2rem;
        }

        .card-stat {
            padding: 0.875rem 1.25rem;
            border-radius: 14px;
            font-weight: 600;
            font-size: 0.9375rem;
            transition: all 0.3s;
        }

        .card-stat.highlight {
            background: #ffffff;
            color: #000000;
            border: 1px solid #ffffff;
            font-weight: 700;
        }

        .card-stat:not(.highlight) {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
            color: rgba(255, 255, 255, 0.9);
        }

        .dashboard-card:hover .card-stat {
            transform: translateX(8px);
        }

        .card-button {
            display: inline-flex;
            align-items: center;
            gap: 0.625rem;
            font-weight: 900;
            font-size: 0.875rem;
            letter-spacing: 0.08em;
            color: #ffffff;
            transition: gap 0.4s cubic-bezier(0.16, 1, 0.3, 1);
        }

        .dashboard-card:hover .card-button {
            gap: 1.25rem;
        }

        .arrow-icon {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 28px;
            height: 28px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
            transition: all 0.4s;
        }

        .dashboard-card:hover .arrow-icon {
            background: #ffffff;
            color: #000000;
        }

        .card-shine {
            position: absolute;
            bottom: 0;
            right: 0;
            width: 200px;
            height: 200px;
            background: radial-gradient(circle, rgba(255,255,255,0.08) 0%, transparent 70%);
            border-radius: 100% 0 0 0;
            opacity: 0;
            transition: opacity 0.6s;
        }

        .dashboard-card:hover .card-shine {
            opacity: 1;
        }

        /* Footer */
        .footer {
            border-top: 1px solid rgba(255, 255, 255, 0.08);
            padding: 2.5rem 2rem;
            text-align: center;
            animation: fadeIn 1.2s ease-out 1s both;
        }

        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        .footer p {
            font-size: 0.875rem;
            color: rgba(255, 255, 255, 0.3);
            font-weight: 500;
            letter-spacing: 0.05em;
        }

        /* Iconos SVG */
        .icon {
            width: 18px;
            height: 18px;
        }

        .icon-lg {
            width: 36px;
            height: 36px;
        }

        /* Responsive */
        @media (max-width: 1200px) {
            .hero-title {
                font-size: 3rem;
            }

            .cards-container {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 768px) {
            .navbar-container {
                flex-direction: column;
                gap: 1.5rem;
                padding: 1.25rem 1.5rem;
            }

            .navbar-right {
                width: 100%;
                justify-content: space-between;
            }

            .hero-section {
                padding: 4rem 1.5rem 3rem;
            }

            .hero-title {
                font-size: 2.5rem;
            }

            .hero-subtitle {
                font-size: 1rem;
            }

            .cards-container {
                grid-template-columns: 1fr;
                padding: 0 1.5rem 5rem;
            }

            .dashboard-card {
                padding: 2rem;
            }

            .card-title {
                font-size: 1.75rem;
            }
        }

        @media (max-width: 480px) {
            .hero-title {
                font-size: 2rem;
            }

            .card-icon {
                width: 60px;
                height: 60px;
            }
        }
    </style>
</head>
<body>
    <div class="bg-effects">
        <div class="grid-pattern"></div>
        <div class="spotlight spotlight-1"></div>
        <div class="spotlight spotlight-2"></div>
        <div class="spotlight spotlight-3"></div>
        <div class="noise-overlay"></div>
    </div>

    <div class="content-wrapper">
        <!-- Navbar -->
        <nav class="navbar">
            <div class="navbar-container">
                <div class="navbar-brand">
                    <div class="logo-container">
                        <div class="logo-icon">
                            <div class="logo-icon-inner"></div>
                        </div>
                    </div>
                    <div class="logo-text">
                        <h1>RIALTO</h1>
                        <p>CORP</p>
                    </div>
                </div>

                <div class="navbar-right">
                    <div class="user-info">
                        <div class="user-avatar">
                            <svg class="icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                            </svg>
                        </div>
                        <span class="user-name"><?= htmlspecialchars($nombre_usuario) ?></span>
                    </div>

                    <a href="../logout.php" class="btn-logout">
                        <svg class="icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path>
                        </svg>
                        Salir
                    </a>
                </div>
            </div>
        </nav>

        <!-- Hero Section -->
        <section class="hero-section">
            <h2 class="hero-title">
                <span class="greeting">Bienvenido,</span><br>
                <span class="username"><?= htmlspecialchars($nombre_usuario) ?></span>
            </h2>
            <p class="hero-subtitle">Tablero de capacitación profesional</p>
        </section>

        <!-- Main Cards -->
        <div class="cards-container">
            <a href="ver_cursos.php" class="dashboard-card">
                <div class="card-glow"></div>
                <div class="card-content">
                    <div class="card-icon">
                        <svg class="icon-lg" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path>
                        </svg>
                    </div>
                    <h3 class="card-title">Ver cursos</h3>
                    <p class="card-description">Accede a todos tus materiales de estudio y recursos de capacitación asignados</p>
                    <div class="card-stats">
                        <div class="card-stat highlight">
                            <?= $total_cursos ?> Curso<?= $total_cursos != 1 ? 's' : '' ?> asignado<?= $total_cursos != 1 ? 's' : '' ?>
                        </div>
                    </div>
                    <div class="card-button">
                        <span>IR AL CONTENIDO</span>
                        <span class="arrow-icon">
                            <svg class="icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"></path>
                            </svg>
                        </span>
                    </div>
                </div>
                <div class="card-shine"></div>
            </a>

            <a href="mis_resultados.php" class="dashboard-card">
                <div class="card-glow"></div>
                <div class="card-content">
                    <div class="card-icon">
                        <svg class="icon-lg" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
                        </svg>
                    </div>
                    <h3 class="card-title">Mis resultados</h3>
                    <p class="card-description">Consulta tu rendimiento académico, calificaciones y progreso detallado</p>
                    <div class="card-stats">
                        <div class="card-stat">
                            <?= $total_resultados ?> evaluacione<?= $total_resultados != 1 ? 's' : '' ?> completada<?= $total_resultados != 1 ? 's' : '' ?>
                        </div>
                        <div class="card-stat highlight">
                            Promedio general: <?= $promedio ?>%
                        </div>
                    </div>
                    <div class="card-button">
                        <span>VER NOTAS</span>
                        <span class="arrow-icon">
                            <svg class="icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"></path>
                            </svg>
                        </span>
                    </div>
                </div>
                <div class="card-shine"></div>
            </a>
        </div>

        <!-- Footer -->
        <footer class="footer">
            <p>RIALTO CORP. © <?= date('Y') ?> — TODOS LOS DERECHOS RESERVADOS</p>
        </footer>
    </div>
</body>
</html>