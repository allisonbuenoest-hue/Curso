<?php
session_start();
if(!isset($_SESSION['id_usuario'])){
    header("Location: ../login.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel Administrador | RiAlto</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { 
            background: #0a0a0a;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            color: #ffffff;
            min-height: 100vh;
            overflow-x: hidden;
        }
        .bg-animated {
            position: fixed; top: 0; left: 0; width: 100%; height: 100%; z-index: 0;
            background: 
                radial-gradient(circle at 20% 50%, rgba(255,255,255,0.03) 0%, transparent 50%),
                radial-gradient(circle at 80% 80%, rgba(255,255,255,0.02) 0%, transparent 50%),
                radial-gradient(circle at 40% 20%, rgba(255,255,255,0.02) 0%, transparent 50%);
        }
        .grid-overlay {
            position: fixed; top: 0; left: 0; width: 100%; height: 100%; z-index: 0;
            background-image: 
                linear-gradient(rgba(255,255,255,0.03) 1px, transparent 1px),
                linear-gradient(90deg, rgba(255,255,255,0.03) 1px, transparent 1px);
            background-size: 50px 50px;
            opacity: 0.3;
        }
        .content-wrapper { position: relative; z-index: 1; }

        /* Navbar */
        .navbar { 
            background: rgba(0,0,0,0.6);
            backdrop-filter: blur(20px);
            border-bottom: 1px solid rgba(255,255,255,0.1);
            padding: 1.5rem 0;
            position: sticky; top: 0; z-index: 1000;
        }
        .navbar-brand { 
            font-weight: 900; letter-spacing: -1px; font-size: 1.75rem;
            text-transform: uppercase;
            background: linear-gradient(135deg, #ffffff 0%, #a0a0a0 100%);
            -webkit-background-clip: text; -webkit-text-fill-color: transparent; background-clip: text;
        }
        .navbar-brand span { color: #606060; font-weight: 300; margin-left: 0.5rem; font-size: 0.875rem; letter-spacing: 2px; }
        .btn-logout {
            background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.15);
            color: #ffffff; padding: 0.65rem 2rem; border-radius: 50px;
            font-size: 0.875rem; font-weight: 600; transition: all 0.3s ease;
            position: relative; overflow: hidden;
        }
        .btn-logout:hover { background: rgba(255,255,255,0.1); border-color: rgba(255,255,255,0.3); color: #fff; transform: translateY(-2px); }

        /* Header */
        .header-section { padding: 5rem 0 4rem; }
        .header-section h1 {
            font-size: 3.5rem; font-weight: 900;
            background: linear-gradient(135deg, #ffffff 0%, #808080 100%);
            -webkit-background-clip: text; -webkit-text-fill-color: transparent; background-clip: text;
            margin-bottom: 1rem; letter-spacing: -2px; line-height: 1.1;
            animation: fadeInUp 0.8s ease;
        }
        .header-section p { color: #a0a0a0; font-size: 1.125rem; animation: fadeInUp 0.8s ease 0.2s both; }
        @keyframes fadeInUp { from { opacity:0; transform:translateY(30px); } to { opacity:1; transform:translateY(0); } }

        /* Flujo badge */
        .flujo-badge {
            display: inline-flex; align-items: center; gap: 8px;
            background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.1);
            padding: 0.5rem 1.25rem; border-radius: 50px;
            font-size: 0.75rem; font-weight: 600; letter-spacing: 1px;
            color: #a0a0a0; margin-bottom: 2rem;
            animation: fadeInUp 0.8s ease 0.4s both;
        }
        .flujo-badge .step { color: #fff; }
        .flujo-badge .sep { opacity: 0.3; }

        /* Cards */
        .cards-container { padding: 3rem 0 5rem; }
        .module-card {
            background: rgba(255,255,255,0.03);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255,255,255,0.1);
            border-radius: 24px; padding: 3rem; height: 100%;
            display: flex; flex-direction: column;
            transition: all 0.5s cubic-bezier(0.4,0,0.2,1);
            position: relative; overflow: hidden;
            animation: fadeInUp 0.8s ease both;
        }
        .module-card:nth-child(1) { animation-delay: 0.5s; }
        .module-card:nth-child(2) { animation-delay: 0.6s; }
        .module-card:nth-child(3) { animation-delay: 0.7s; }
        .module-card:nth-child(4) { animation-delay: 0.8s; }

        .module-card::before {
            content: ''; position: absolute; top: 0; left: 0; right: 0; height: 2px;
            background: linear-gradient(90deg, transparent, #ffffff, transparent);
            opacity: 0; transition: opacity 0.3s ease;
        }
        .module-card:hover { transform: translateY(-12px) scale(1.02); background: rgba(255,255,255,0.06); border-color: rgba(255,255,255,0.2); box-shadow: 0 20px 60px rgba(0,0,0,0.4); }
        .module-card:hover::before { opacity: 1; }

        /* Card especial: primer paso */
        .module-card.step-first { border-color: rgba(255,255,255,0.2); }
        .module-card.step-first .step-indicator {
            position: absolute; top: 1.5rem; left: 1.5rem;
            background: #ffffff; color: #000000;
            width: 28px; height: 28px; border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            font-size: 0.7rem; font-weight: 900; letter-spacing: 0;
        }
        .module-card.step-second .step-indicator {
            position: absolute; top: 1.5rem; left: 1.5rem;
            background: rgba(255,255,255,0.15); color: #ffffff;
            width: 28px; height: 28px; border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            font-size: 0.7rem; font-weight: 900;
        }

        .icon-box {
            width: 90px; height: 90px; background: rgba(255,255,255,0.08);
            display: flex; align-items: center; justify-content: center;
            border-radius: 20px; margin-bottom: 2rem;
            border: 1px solid rgba(255,255,255,0.1);
            transition: all 0.5s cubic-bezier(0.4,0,0.2,1);
        }
        .module-card:hover .icon-box { background: #ffffff; transform: scale(1.1) rotate(5deg); box-shadow: 0 10px 30px rgba(255,255,255,0.3); }
        .icon-box i { font-size: 2.5rem; color: #ffffff; transition: all 0.5s ease; position: relative; z-index: 1; }
        .module-card:hover .icon-box i { color: #000000; }

        .card-badge {
            position: absolute; top: 1.5rem; right: 1.5rem;
            background: rgba(255,255,255,0.1); padding: 0.375rem 0.875rem;
            border-radius: 20px; font-size: 0.75rem; font-weight: 600;
            color: #ffffff; text-transform: uppercase; letter-spacing: 1px;
            border: 1px solid rgba(255,255,255,0.1);
        }
        .card-title { font-weight: 800; font-size: 1.75rem; margin-bottom: 1rem; color: #fff; letter-spacing: -0.5px; position: relative; z-index: 1; }
        .card-text { color: #a0a0a0; font-size: 1rem; line-height: 1.7; margin-bottom: 2.5rem; flex-grow: 1; font-weight: 400; position: relative; z-index: 1; }

        .btn-module {
            background: #ffffff; color: #000000; border: none; border-radius: 12px;
            padding: 1rem 2rem; font-weight: 700; font-size: 0.9375rem;
            transition: all 0.3s cubic-bezier(0.4,0,0.2,1);
            text-decoration: none; display: inline-block; text-align: center;
            position: relative; overflow: hidden; z-index: 1;
        }
        .btn-module:hover { background: #000; color: #fff; transform: translateY(-3px); box-shadow: 0 10px 30px rgba(255,255,255,0.2); }
        .btn-module i { margin-left: 0.5rem; transition: transform 0.3s ease; }
        .btn-module:hover i { transform: translateX(5px); }

        /* Separador de flujo */
        .flujo-divider {
            display: flex; align-items: center; gap: 1rem;
            margin: 2rem 0 1rem; opacity: 0.4;
        }
        .flujo-divider::before, .flujo-divider::after {
            content: ''; flex: 1; height: 1px; background: rgba(255,255,255,0.2);
        }
        .flujo-divider span { font-size: 0.7rem; font-weight: 700; letter-spacing: 2px; text-transform: uppercase; color: #666; white-space: nowrap; }

        @media (max-width: 768px) {
            .header-section h1 { font-size: 2.5rem; }
            .module-card { padding: 2rem; }
        }
    </style>
</head>
<body>
<div class="bg-animated"></div>
<div class="grid-overlay"></div>
<div class="content-wrapper">

    <nav class="navbar navbar-expand-lg">
        <div class="container">
            <a class="navbar-brand" href="#">RIALTO <span>ADMIN</span></a>
            <a href="../logout.php" class="btn-logout">Cerrar sesión <i class="bi bi-box-arrow-right ms-2"></i></a>
        </div>
    </nav>

    <div class="header-section">
        <div class="container">
            <h1>Panel de Control</h1>
            <p>Gestión avanzada de contenido y análisis de rendimiento</p>
            <div class="flujo-badge mt-3">
                <span class="step">1. Crear diapositivas</span>
                <span class="sep">→</span>
                <span class="step">2. Crear curso</span>
                <span class="sep">→</span>
                <span>Asignar &amp; Publicar</span>
            </div>
        </div>
    </div>

    <div class="cards-container">
        <div class="container">

            <!-- Fila 1: Flujo principal -->
            <div class="row g-4 mb-2">
                <!-- Diapositivas: PASO 1 -->
                <div class="col-lg-6">
                    <div class="module-card step-first">
                        <div class="step-indicator">1</div>
                        <span class="card-badge">Primero</span>
                        <div class="icon-box" style="margin-top:1rem;">
                            <i class="bi bi-easel"></i>
                        </div>
                        <h4 class="card-title">Biblioteca de Diapositivas</h4>
                        <p class="card-text">Crea y gestiona diapositivas de forma independiente. El material visual existe en una biblioteca global y puede asignarse a cualquier curso después.</p>
                        <a href="diapositivas.php" class="btn-module">
                            Gestionar Diapositivas <i class="bi bi-arrow-right"></i>
                        </a>
                    </div>
                </div>

                <!-- Cursos: PASO 2 -->
                <div class="col-lg-6">
                    <div class="module-card step-second">
                        <div class="step-indicator">2</div>
                        <span class="card-badge">Segundo</span>
                        <div class="icon-box" style="margin-top:1rem;">
                            <i class="bi bi-mortarboard"></i>
                        </div>
                        <h4 class="card-title">Cursos</h4>
                        <p class="card-text">Crea programas de formación y selecciona las diapositivas que ya existen en la biblioteca. Asigna trabajadores, configura el examen y publica.</p>
                        <a href="cursos.php" class="btn-module">
                            Administrar Cursos <i class="bi bi-arrow-right"></i>
                        </a>
                    </div>
                </div>
            </div>

            <div class="flujo-divider">
                <span>Herramientas adicionales</span>
            </div>

            <!-- Fila 2: Analytics -->
            <div class="row g-4">
                <div class="col-lg-12">
                    <div class="module-card">
                        <span class="card-badge">Analytics</span>
                        <div class="icon-box">
                            <i class="bi bi-graph-up-arrow"></i>
                        </div>
                        <h4 class="card-title">Resultados</h4>
                        <p class="card-text">Dashboard completo de métricas y KPIs. Analiza el rendimiento de los estudiantes y genera reportes detallados en tiempo real.</p>
                        <a href="resultados.php" class="btn-module">
                            Ver Analytics <i class="bi bi-arrow-right"></i>
                        </a>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>
<script src="../inactividad.js"></script>
</body>
</html>