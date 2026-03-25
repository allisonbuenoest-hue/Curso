<?php
session_start();

// 1. Verificación de sesión
if (!isset($_SESSION['id_usuario'])) {
    header("Location: ../login.php");
    exit();
}

require_once "../conexion.php";

$curso_id = isset($_GET['curso']) ? intval($_GET['curso']) : 0;
$usuario = $_SESSION['id_usuario'];

// --- VISTA 1: SELECTOR DE CURSOS (Si no hay curso seleccionado) ---
if (!$curso_id) {
    $todos = $conn->query("SELECT c.id_curso, c.titulo, c.descripcion,
                            (SELECT COUNT(DISTINCT d.id_diapositiva) 
                             FROM diapositivas d 
                             LEFT JOIN curso_diapositivas cd ON d.id_diapositiva = cd.diapositiva_id 
                             WHERE d.curso_id = c.id_curso OR cd.curso_id = c.id_curso) AS total_slides
                            FROM cursos c
                            JOIN curso_estudiantes ce ON c.id_curso = ce.curso_id
                            WHERE ce.id_usuario = $usuario
                            ORDER BY c.titulo ASC");
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Presentaciones | RiAlto Academy</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        html, body {
            height: 100%;
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #0f172a 0%, #1e293b 50%, #0f172a 100%);
            color: #ffffff;
            overflow-x: hidden;
        }

        /* Header */
        .topbar {
            height: 80px;
            background: rgba(0, 0, 0, 0.3);
            backdrop-filter: blur(20px);
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 3rem;
            position: sticky;
            top: 0;
            z-index: 100;
        }

        .topbar-logo {
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 1.5rem;
            font-weight: 900;
            text-decoration: none;
            color: #ffffff;
            transition: all 0.3s;
        }

        .topbar-logo i {
            font-size: 2rem;
            background: linear-gradient(135deg, #06b6d4 0%, #3b82f6 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .topbar-logo:hover {
            transform: scale(1.05);
        }

        .btn-back {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 12px 24px;
            background: linear-gradient(135deg, #06b6d4 0%, #3b82f6 100%);
            color: #ffffff;
            font-size: 0.875rem;
            font-weight: 700;
            text-decoration: none;
            border-radius: 12px;
            transition: all 0.3s;
            box-shadow: 0 4px 15px rgba(6, 182, 212, 0.3);
        }

        .btn-back:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(6, 182, 212, 0.5);
        }

        /* Hero Section */
        .hero {
            padding: 5rem 3rem 3rem;
            max-width: 1400px;
            margin: 0 auto;
            text-align: center;
            position: relative;
        }

        .hero::before {
            content: '';
            position: absolute;
            top: 0;
            left: 50%;
            transform: translateX(-50%);
            width: 600px;
            height: 600px;
            background: radial-gradient(circle, rgba(6, 182, 212, 0.15) 0%, transparent 70%);
            border-radius: 50%;
            pointer-events: none;
        }

        .hero h1 {
            font-size: 4rem;
            font-weight: 900;
            margin-bottom: 1rem;
            background: linear-gradient(135deg, #ffffff 0%, #06b6d4 50%, #3b82f6 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            position: relative;
            animation: fadeInUp 0.8s ease;
        }

        .hero p {
            font-size: 1.25rem;
            color: rgba(255, 255, 255, 0.7);
            max-width: 600px;
            margin: 0 auto;
            position: relative;
            animation: fadeInUp 0.8s ease 0.2s both;
        }

        /* Stats Bar */
        .stats-bar {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
            max-width: 1400px;
            margin: 0 auto 3rem;
            padding: 0 3rem;
            animation: fadeInUp 0.8s ease 0.4s both;
        }

        .stat-card {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 16px;
            padding: 1.5rem;
            display: flex;
            align-items: center;
            gap: 1rem;
            transition: all 0.3s;
        }

        .stat-card:hover {
            background: rgba(255, 255, 255, 0.08);
            border-color: rgba(6, 182, 212, 0.5);
            transform: translateY(-4px);
        }

        .stat-icon {
            width: 60px;
            height: 60px;
            background: linear-gradient(135deg, rgba(6, 182, 212, 0.2) 0%, rgba(59, 130, 246, 0.2) 100%);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            color: #06b6d4;
        }

        .stat-info h3 {
            font-size: 2rem;
            font-weight: 900;
            color: #ffffff;
        }

        .stat-info p {
            font-size: 0.875rem;
            color: rgba(255, 255, 255, 0.6);
        }

        /* Grid */
        .grid {
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 3rem 5rem;
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 2rem;
        }

        /* Cards */
        .card {
            background: rgba(255, 255, 255, 0.03);
            backdrop-filter: blur(10px);
            border: 2px solid rgba(255, 255, 255, 0.1);
            border-radius: 20px;
            overflow: hidden;
            text-decoration: none;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
            animation: fadeInUp 0.6s ease both;
        }

        .card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(135deg, rgba(6, 182, 212, 0.1) 0%, rgba(59, 130, 246, 0.1) 100%);
            opacity: 0;
            transition: opacity 0.4s;
        }

        .card:hover {
            transform: translateY(-8px) scale(1.02);
            border-color: rgba(6, 182, 212, 0.5);
            box-shadow: 0 20px 60px rgba(6, 182, 212, 0.3);
        }

        .card:hover::before {
            opacity: 1;
        }

        .card-body {
            padding: 2.5rem;
            min-height: 180px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            text-align: center;
            position: relative;
            background: linear-gradient(135deg, rgba(15, 23, 42, 0.8) 0%, rgba(30, 41, 59, 0.6) 100%);
        }

        .card-icon {
            font-size: 3rem;
            margin-bottom: 1rem;
            background: linear-gradient(135deg, #06b6d4 0%, #3b82f6 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .card-title {
            font-size: 1.25rem;
            font-weight: 800;
            color: #ffffff;
            margin-bottom: 0.5rem;
            line-height: 1.4;
        }

        .card-description {
            font-size: 0.875rem;
            color: rgba(255, 255, 255, 0.6);
            line-height: 1.6;
        }

        .card-footer-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 1.25rem 2rem;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            background: rgba(0, 0, 0, 0.2);
            position: relative;
        }

        .card-footer-row span:first-child {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            color: rgba(255, 255, 255, 0.8);
            font-weight: 600;
        }

        .card-footer-row span:first-child i {
            color: #06b6d4;
        }

        .card-footer-row span:last-child {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            color: #06b6d4;
            font-weight: 700;
            transition: gap 0.3s;
        }

        .card:hover .card-footer-row span:last-child {
            gap: 1rem;
        }

        /* Animations */
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Animation delays for cards */
        .card:nth-child(1) { animation-delay: 0.1s; }
        .card:nth-child(2) { animation-delay: 0.2s; }
        .card:nth-child(3) { animation-delay: 0.3s; }
        .card:nth-child(4) { animation-delay: 0.4s; }
        .card:nth-child(5) { animation-delay: 0.5s; }
        .card:nth-child(6) { animation-delay: 0.6s; }

        /* Responsive */
        @media (max-width: 1024px) {
            .hero h1 { font-size: 3rem; }
            .grid { grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); }
        }

        @media (max-width: 768px) {
            .topbar { padding: 0 1.5rem; height: 70px; }
            .hero { padding: 3rem 1.5rem 2rem; }
            .hero h1 { font-size: 2.5rem; }
            .hero p { font-size: 1rem; }
            .stats-bar { grid-template-columns: 1fr; padding: 0 1.5rem; }
            .grid { grid-template-columns: 1fr; padding: 0 1.5rem 3rem; gap: 1.5rem; }
            .card-body { padding: 2rem; }
        }

        /* Scrollbar */
        ::-webkit-scrollbar {
            width: 10px;
        }

        ::-webkit-scrollbar-track {
            background: rgba(0, 0, 0, 0.2);
        }

        ::-webkit-scrollbar-thumb {
            background: rgba(6, 182, 212, 0.5);
            border-radius: 5px;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: rgba(6, 182, 212, 0.7);
        }
    </style>
</head>
<body>
    <header class="topbar">
        <a href="index.php" class="topbar-logo">
            <i class="bi bi-hexagon-fill"></i>
            <span>RiAlto Academy</span>
        </a>
        <a href="index.php" class="btn-back">
            <i class="bi bi-house-door"></i> Panel Principal
        </a>
    </header>

    <section class="hero">
        <h1>Materiales de Formación</h1>
        <p>Explora nuestras presentaciones interactivas y lleva tu aprendizaje al siguiente nivel</p>
    </section>

    <div class="stats-bar">
        <div class="stat-card">
            <div class="stat-icon"><i class="bi bi-book"></i></div>
            <div class="stat-info">
                <h3><?php echo $todos->num_rows; ?></h3>
                <p>Cursos Disponibles</p>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon"><i class="bi bi-collection-play"></i></div>
            <div class="stat-info">
                <h3>Premium</h3>
                <p>Contenido de Calidad</p>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon"><i class="bi bi-trophy"></i></div>
            <div class="stat-info">
                <h3>100%</h3>
                <p>A tu Ritmo</p>
            </div>
        </div>
    </div>

    <div class="grid">
        <?php while ($c = $todos->fetch_assoc()): ?>
            <a href="ver_diapositivas.php?curso=<?= $c['id_curso'] ?>" class="card">
                <div class="card-body">
                    <i class="bi bi-mortarboard-fill card-icon"></i>
                    <div class="card-title"><?= htmlspecialchars($c['titulo']) ?></div>
                    <?php if (!empty($c['descripcion'])): ?>
                        <p class="card-description"><?= htmlspecialchars(substr($c['descripcion'], 0, 100)) ?><?= strlen($c['descripcion']) > 100 ? '...' : '' ?></p>
                    <?php endif; ?>
                </div>
                <div class="card-footer-row">
                    <span><i class="bi bi-layers"></i> <?= intval($c['total_slides']) ?> slides</span>
                    <span>Ver curso <i class="bi bi-arrow-right"></i></span>
                </div>
            </a>
        <?php endwhile; ?>
    </div>
</body>
</html>
<?php exit; } // Fin Vista 1

// --- LÓGICA DE VALIDACIÓN PARA EL VISOR ---
$stmt = $conn->prepare("SELECT * FROM cursos WHERE id_curso = ?");
$stmt->bind_param("i", $curso_id);
$stmt->execute();
$curso = $stmt->get_result()->fetch_assoc();
$stmt->close();

$stmt_check = $conn->prepare("SELECT 1 FROM curso_estudiantes WHERE id_usuario = ? AND curso_id = ? LIMIT 1");
$stmt_check->bind_param("ii", $usuario, $curso_id);
$stmt_check->execute();
$acceso_permitido = $stmt_check->get_result()->fetch_assoc();
$stmt_check->close();

// Si el curso no existe o el usuario no está inscrito
if (!$curso || !$acceso_permitido) {
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Error | RiAlto Academy</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@600;700;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Inter', sans-serif;
            height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
            text-align: center;
            color: #ffffff;
        }
        .error-box {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(20px);
            padding: 3rem;
            border: 2px solid rgba(255, 255, 255, 0.1);
            border-radius: 24px;
            max-width: 500px;
            animation: fadeIn 0.6s ease;
        }
        .error-icon {
            font-size: 4rem;
            color: #ef4444;
            margin-bottom: 1.5rem;
        }
        h2 {
            font-size: 2rem;
            margin-bottom: 1rem;
            font-weight: 900;
        }
        p {
            color: rgba(255, 255, 255, 0.7);
            margin-bottom: 2rem;
            line-height: 1.6;
        }
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 14px 32px;
            background: linear-gradient(135deg, #06b6d4 0%, #3b82f6 100%);
            color: #fff;
            text-decoration: none;
            font-weight: 700;
            border-radius: 12px;
            transition: all 0.3s;
            box-shadow: 0 4px 15px rgba(6, 182, 212, 0.3);
        }
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(6, 182, 212, 0.5);
        }
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
    </style>
</head>
<body>
    <div class="error-box">
        <i class="bi bi-shield-x error-icon"></i>
        <h2>Acceso Denegado</h2>
        <p>El curso no existe o no tienes los permisos necesarios para acceder a este contenido.</p>
        <a href="ver_diapositivas.php" class="btn">
            <i class="bi bi-arrow-left"></i> Volver al catálogo
        </a>
    </div>
</body>
</html>
<?php exit; } 

// Cargar Diapositivas
$slides = [];
$stmt = $conn->prepare(
    "SELECT d.* FROM diapositivas d
     LEFT JOIN curso_diapositivas cd ON cd.diapositiva_id = d.id_diapositiva
     WHERE d.curso_id = ? OR cd.curso_id = ?
     ORDER BY COALESCE(cd.orden, d.orden, d.id_diapositiva) ASC"
);
$stmt->bind_param("ii", $curso_id, $curso_id);
$stmt->execute();
$res = $stmt->get_result();
while ($row = $res->fetch_assoc()) { $slides[] = $row; }
$stmt->close();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($curso['titulo']) ?> — RiAlto Academy</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            height: 100vh;
            overflow: hidden;
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #0a0a0a 0%, #1a1a2e 50%, #0a0a0a 100%);
        }
        
        .viewer {
            display: flex;
            flex-direction: column;
            height: 100%;
        }
        
        /* Header */
        .header-viewer {
            height: 80px;
            background: rgba(0, 0, 0, 0.6);
            backdrop-filter: blur(20px);
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            display: flex;
            align-items: center;
            padding: 0 2rem;
            justify-content: space-between;
            position: relative;
            z-index: 10;
        }
        
        .header-title {
            display: flex;
            align-items: center;
            gap: 1rem;
            color: #fff;
        }

        .header-icon {
            font-size: 2rem;
            background: linear-gradient(135deg, #06b6d4 0%, #3b82f6 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        
        .header-text h1 {
            font-size: 1.25rem;
            font-weight: 800;
            color: #ffffff;
        }

        .header-text p {
            font-size: 0.75rem;
            color: rgba(255, 255, 255, 0.5);
        }
        
        .header-actions {
            display: flex;
            gap: 0.75rem;
        }
        
        .header-btn {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
            color: #fff;
            padding: 10px 20px;
            border-radius: 10px;
            text-decoration: none;
            font-weight: 600;
            font-size: 0.875rem;
            transition: all 0.3s;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .header-btn:hover {
            background: rgba(255, 255, 255, 0.1);
            border-color: rgba(6, 182, 212, 0.5);
            transform: translateY(-2px);
        }
        
        /* Stage */
        .stage {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 3rem;
            position: relative;
            overflow: hidden;
            background: radial-gradient(circle at center, rgba(6, 182, 212, 0.05) 0%, transparent 70%);
        }

        .stage::before {
            content: '';
            position: absolute;
            top: 20%;
            left: -10%;
            width: 600px;
            height: 600px;
            background: radial-gradient(circle, rgba(6, 182, 212, 0.1) 0%, transparent 70%);
            border-radius: 50%;
            animation: float 8s ease-in-out infinite;
        }

        .stage::after {
            content: '';
            position: absolute;
            bottom: 20%;
            right: -10%;
            width: 600px;
            height: 600px;
            background: radial-gradient(circle, rgba(59, 130, 246, 0.1) 0%, transparent 70%);
            border-radius: 50%;
            animation: float 8s ease-in-out infinite reverse;
        }

        @keyframes float {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-30px); }
        }
        
        .slide-wrapper {
            width: 100%;
            height: 100%;
            max-width: 1400px;
            max-height: 800px;
            perspective: 1500px;
            position: relative;
            z-index: 1;
        }
        
        .slide {
            width: 100%;
            height: 100%;
            background: #ffffff;
            border-radius: 24px;
            box-shadow: 0 30px 90px rgba(0, 0, 0, 0.5), 0 0 80px rgba(6, 182, 212, 0.2);
            overflow: hidden;
            display: flex;
            flex-direction: column;
            transition: transform 0.5s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .slide:hover {
            transform: translateZ(10px);
        }
        
        .slide-content {
            display: flex;
            height: 100%;
            width: 100%;
        }
        
        .slide-text {
            flex: 1;
            padding: 4rem;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            overflow-y: auto;
            background: linear-gradient(135deg, #ffffff 0%, #f8fafc 100%);
        }
        
        .slide-number {
            display: inline-block;
            padding: 0.5rem 1rem;
            background: linear-gradient(135deg, rgba(6, 182, 212, 0.1) 0%, rgba(59, 130, 246, 0.1) 100%);
            border: 1px solid rgba(6, 182, 212, 0.2);
            border-radius: 8px;
            color: #0891b2;
            font-size: 0.75rem;
            font-weight: 700;
            margin-bottom: 1.5rem;
        }
        
        .slide-text h1 {
            font-size: 3rem;
            margin-bottom: 2rem;
            font-weight: 900;
            line-height: 1.2;
            color: #0f172a;
            background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        
        .slide-text p, .slide-text div {
            font-size: 1.125rem;
            line-height: 1.8;
            color: #475569;
            margin-bottom: 1rem;
        }

        .slide-link {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 1rem 1.5rem;
            background: linear-gradient(135deg, #3b82f6 0%, #06b6d4 100%);
            color: #ffffff;
            text-decoration: none;
            font-weight: 700;
            border-radius: 12px;
            margin-top: 1.5rem;
            transition: all 0.3s;
            box-shadow: 0 4px 15px rgba(59, 130, 246, 0.3);
        }

        .slide-link:hover {
            transform: translateY(-2px) scale(1.05);
            box-shadow: 0 8px 25px rgba(59, 130, 246, 0.5);
        }
        
        .slide-media {
            flex: 1;
            padding: 3rem;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
            border-left: 1px solid #e2e8f0;
        }
        
        .slide-media img, .slide-media video {
            max-width: 100%;
            max-height: 100%;
            object-fit: contain;
            border-radius: 16px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.15);
        }
        
        /* Full width cuando no hay media */
        .slide-content.text-only .slide-text {
            flex: 1;
            max-width: 100%;
        }
        
        /* Empty state */
        .slide-empty {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            height: 100%;
            color: #94a3b8;
        }
        
        .slide-empty i {
            font-size: 4rem;
            margin-bottom: 1.5rem;
            opacity: 0.3;
        }
        
        /* Progress bar */
        .progress-container {
            height: 6px;
            background: rgba(0, 0, 0, 0.3);
        }
        
        .progress-fill {
            height: 100%;
            background: linear-gradient(90deg, #06b6d4 0%, #3b82f6 50%, #8b5cf6 100%);
            width: 0%;
            transition: width 0.5s cubic-bezier(0.4, 0, 0.2, 1);
            box-shadow: 0 0 20px rgba(6, 182, 212, 0.5);
        }
        
        /* Footer Controls */
        .footer-controls {
            height: 100px;
            background: rgba(0, 0, 0, 0.8);
            backdrop-filter: blur(20px);
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 3rem;
            gap: 2rem;
        }
        
        .counter-display {
            color: #fff;
            font-weight: 900;
            font-size: 1.5rem;
            min-width: 120px;
            text-align: center;
            font-variant-numeric: tabular-nums;
        }
        
        .counter-display span {
            color: rgba(255, 255, 255, 0.4);
        }
        
        .nav-controls {
            display: flex;
            gap: 1rem;
        }
        
        .nav-btn {
            width: 60px;
            height: 60px;
            border: 2px solid rgba(255, 255, 255, 0.2);
            background: rgba(255, 255, 255, 0.05);
            color: #fff;
            cursor: pointer;
            border-radius: 14px;
            font-size: 1.5rem;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .nav-btn:hover:not(:disabled) {
            background: linear-gradient(135deg, #06b6d4 0%, #3b82f6 100%);
            border-color: transparent;
            transform: scale(1.1);
            box-shadow: 0 8px 25px rgba(6, 182, 212, 0.4);
        }
        
        .nav-btn:disabled {
            opacity: 0.2;
            cursor: not-allowed;
        }
        
        .nav-btn:active:not(:disabled) {
            transform: scale(0.95);
        }
        
        .action-buttons {
            display: flex;
            gap: 1rem;
        }
        
        .btn-action {
            padding: 14px 28px;
            border: none;
            border-radius: 12px;
            font-weight: 700;
            font-size: 0.9rem;
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            text-decoration: none;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            color: #fff;
            box-shadow: 0 4px 15px rgba(16, 185, 129, 0.3);
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(16, 185, 129, 0.5);
        }
        
        .btn-secondary {
            background: rgba(255, 255, 255, 0.05);
            color: #fff;
            border: 1px solid rgba(255, 255, 255, 0.2);
        }
        
        .btn-secondary:hover {
            background: rgba(255, 255, 255, 0.1);
            border-color: rgba(255, 255, 255, 0.3);
        }
        
        /* Responsive */
        @media (max-width: 1024px) {
            .slide-content {
                flex-direction: column;
            }
            .slide-media {
                border-left: none;
                border-top: 1px solid #e2e8f0;
                padding: 2rem;
            }
            .slide-text {
                padding: 3rem;
            }
            .stage {
                padding: 2rem;
            }
        }
        
        @media (max-width: 768px) {
            .header-viewer {
                padding: 0 1.5rem;
            }
            .header-title h1 {
                font-size: 1rem;
            }
            .footer-controls {
                padding: 0 1.5rem;
                flex-wrap: wrap;
                gap: 1rem;
                height: auto;
                padding-top: 1rem;
                padding-bottom: 1rem;
            }
            .slide-text {
                padding: 2rem 1.5rem;
            }
            .slide-text h1 {
                font-size: 2rem;
            }
            .slide-media {
                padding: 1.5rem;
            }
            .nav-btn {
                width: 50px;
                height: 50px;
                font-size: 1.2rem;
            }
            .btn-action {
                padding: 12px 20px;
                font-size: 0.8rem;
            }
            .stage {
                padding: 1.5rem;
            }
        }

        /* Scrollbar personalizado */
        .slide-text::-webkit-scrollbar {
            width: 8px;
        }

        .slide-text::-webkit-scrollbar-track {
            background: rgba(0, 0, 0, 0.05);
        }

        .slide-text::-webkit-scrollbar-thumb {
            background: rgba(6, 182, 212, 0.3);
            border-radius: 4px;
        }

        .slide-text::-webkit-scrollbar-thumb:hover {
            background: rgba(6, 182, 212, 0.5);
        }
    </style>
</head>
<body>
<div class="viewer">
    <!-- Header -->
    <header class="header-viewer">
        <div class="header-title">
            <i class="bi bi-hexagon-fill header-icon"></i>
            <div class="header-text">
                <h1><?= htmlspecialchars($curso['titulo']) ?></h1>
                <p>Presentación Interactiva</p>
            </div>
        </div>
        <div class="header-actions">
            <a href="ver_curso.php?id=<?= $curso_id ?>" class="header-btn">
                <i class="bi bi-arrow-left"></i>
                <span>Volver</span>
            </a>
            <button class="header-btn" onclick="document.documentElement.requestFullscreen()" title="Pantalla completa (F11 o Fn+F)">
                <i class="bi bi-fullscreen"></i>
            </button>
        </div>
    </header>

    <!-- Stage (Visor) -->
    <div class="stage" id="stage">
        <div class="slide-wrapper">
            <div class="slide" id="slideEl">
                <div class="slide-empty">
                    <i class="bi bi-hourglass-split"></i>
                    <p>Cargando diapositivas...</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Progress -->
    <div class="progress-container">
        <div class="progress-fill" id="progressFill"></div>
    </div>

    <!-- Footer Controls -->
    <div class="footer-controls">
        <div class="counter-display" id="counter">
            00 <span>/</span> 00
        </div>
        
        <div class="nav-controls">
            <button class="nav-btn" id="btnPrev" onclick="go(-1)" title="Anterior (←)">
                <i class="bi bi-chevron-left"></i>
            </button>
            <button class="nav-btn" id="btnNext" onclick="go(1)" title="Siguiente (→)">
                <i class="bi bi-chevron-right"></i>
            </button>
        </div>
        
        <div class="action-buttons">
            <a href="ver_curso.php?id=<?= $curso_id ?>" class="btn-action btn-primary">
                <i class="bi bi-play-circle"></i> Iniciar Evaluación
            </a>
        </div>
    </div>
</div>

<script>
const SLIDES = <?php echo json_encode($slides, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
let cur = 0;

function renderSlide(idx) {
    const el = document.getElementById('slideEl');
    if (SLIDES.length === 0) {
        el.innerHTML = `
            <div class="slide-content">
                <div class="slide-empty">
                    <i class="bi bi-inbox"></i>
                    <p style="margin-top:15px;">No hay diapositivas disponibles</p>
                </div>
            </div>`;
        updateUI();
        return;
    }

    const s = SLIDES[idx];
    const hasMedia = s.video || s.imagen;

    let mediaHtml = '';
    if (s.video && s.video.trim()) {
        mediaHtml = `<div class="slide-media">
            <video controls style="max-width:100%; max-height:100%; border-radius:16px;">
                <source src="../uploads/${encodeURIComponent(s.video)}">
                Tu navegador no soporta videos
            </video>
        </div>`;
    } else if (s.imagen && s.imagen.trim()) {
        mediaHtml = `<div class="slide-media">
            <img src="../uploads/${encodeURIComponent(s.imagen)}" alt="${htmlspecialchars(s.titulo)}" style="border-radius:16px;">
        </div>`;
    }

    let linkHtml = '';
    if (s.link_url && s.link_url.trim()) {
        linkHtml = `<a href="${s.link_url}" target="_blank" rel="noopener" class="slide-link">
            <i class="bi bi-link-45deg"></i> Enlace relacionado
        </a>`;
    }

    const contentClass = hasMedia ? '' : 'text-only';
    
    el.innerHTML = `
        <div class="slide-content ${contentClass}" style="color:${s.color_texto || '#0f172a'}">
            <div class="slide-text">
                <div>
                    <span class="slide-number">Slide ${idx + 1} de ${SLIDES.length}</span>
                    <h1>${s.titulo || 'Sin título'}</h1>
                    <div>${s.contenido || ''}</div>
                    ${linkHtml}
                </div>
            </div>
            ${mediaHtml}
        </div>`;
    
    updateUI();
}

function updateUI() {
    const total = SLIDES.length;
    const counterEl = document.getElementById('counter');
    counterEl.innerHTML = total > 0 ? 
        `${String(cur + 1).padStart(2,'0')} <span>/</span> ${String(total).padStart(2,'0')}` : 
        "00 <span>/</span> 00";
    
    document.getElementById('btnPrev').disabled = (cur === 0);
    document.getElementById('btnNext').disabled = (cur === total - 1);
    document.getElementById('progressFill').style.width = total > 0 ? ((cur + 1) / total * 100) + '%' : '0%';
}

function go(d) {
    if (cur + d >= 0 && cur + d < SLIDES.length) {
        cur += d;
        renderSlide(cur);
    }
}

function htmlspecialchars(str) {
    if (!str) return '';
    return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

// Navegación por teclado
document.addEventListener('keydown', (e) => {
    if (e.key === 'ArrowLeft') go(-1);
    if (e.key === 'ArrowRight') go(1);
    if (e.key === 'Escape' && document.fullscreenElement) document.exitFullscreen();
});

// Inicializar
renderSlide(0);
</script>
</body>
</html>