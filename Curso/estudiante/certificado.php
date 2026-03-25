<?php
session_start();
require_once "../conexion.php";

if (!isset($_SESSION['id_usuario'])) {
    header("Location: ../login.php");
    exit();
}

$id_cert = intval($_GET['id'] ?? 0);

$stmt = $conn->prepare("
    SELECT c.*, u.nombre AS nombre_usuario, cu.titulo AS titulo_curso
    FROM certificados c
    JOIN usuarios u  ON c.usuario_id = u.id_usuario
    JOIN cursos   cu ON c.curso_id   = cu.id_curso
    WHERE c.id_certificado = ?
");
$stmt->bind_param("i", $id_cert);
$stmt->execute();
$cert = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$cert) die('<p style="font-family:sans-serif;padding:40px;">Certificado no encontrado.</p>');
if ($cert['usuario_id'] != $_SESSION['id_usuario']) die('<p style="font-family:sans-serif;padding:40px;">No tienes permiso para ver este certificado.</p>');

$meses = ['January'=>'enero','February'=>'febrero','March'=>'marzo','April'=>'abril','May'=>'mayo','June'=>'junio','July'=>'julio','August'=>'agosto','September'=>'septiembre','October'=>'octubre','November'=>'noviembre','December'=>'diciembre'];
$fecha_mes_es = $meses[date('F', strtotime($cert['fecha']))] ?? date('F', strtotime($cert['fecha']));
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Certificado de Logro | RiAlto</title>
<!-- Cambiadas: Cormorant Garamond para el nombre, Cinzel para la calificación -->
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300;0,400;0,600;1,300;1,400;1,600&family=Cinzel:wght@700;900&family=Great+Vibes&family=Montserrat:wght@400;600;700;800;900&family=Playfair+Display:ital,wght@0,400;0,500;0,700;0,800;1,400;1,500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0;}

body{
    background:linear-gradient(135deg,#e0e0e0 0%,#ebebeb 100%);
    font-family:'Montserrat',sans-serif;
    padding:30px 20px;
    min-height:100vh;
}

/* ══ TOOLBAR ══ */
.toolbar{
    max-width:960px;margin:0 auto 20px;
    display:flex;align-items:center;justify-content:space-between;
    flex-wrap:wrap;gap:10px;background:#fff;
    padding:14px 24px;border-radius:12px;
    box-shadow:0 4px 20px rgba(0,0,0,0.09);
    border:1px solid rgba(0,0,0,0.05);
}
.toolbar-left{display:flex;align-items:center;gap:10px;}
.toolbar-right{display:flex;gap:10px;}
.tb-btn{
    display:inline-flex;align-items:center;gap:7px;
    padding:10px 20px;border:2px solid #222;background:#fff;color:#222;
    font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.06em;
    text-decoration:none;cursor:pointer;transition:all .25s ease;
    font-family:'Montserrat',sans-serif;border-radius:8px;
}
.tb-btn:hover{background:#222;color:#fff;box-shadow:0 5px 18px rgba(0,0,0,0.18);transform:translateY(-1px);}

/* ══════════════════════════════════════════
   CERTIFICADO — 960px fijo
   ══════════════════════════════════════════ */
.cert-wrap{
    width:960px;
    margin:0 auto;
    background:#fff;
    position:relative;
    overflow:hidden;
    box-shadow:0 22px 70px rgba(0,0,0,0.16),0 6px 20px rgba(0,0,0,0.08);
    border-radius:12px;
    border:8px solid #fff;
}

/* Marco interior doble */
.cert-outer-frame{
    position:absolute;inset:8px;
    border:2px solid #222;
    border-radius:5px;z-index:10;pointer-events:none;
}
.cert-outer-frame::after{
    content:'';position:absolute;inset:4px;
    border:1px solid rgba(0,0,0,0.12);
    border-radius:3px;
}

/* ══ CABECERA ══ */
.cert-header{
    width:100%;height:90px;
    background:linear-gradient(135deg,#0a0a0a 0%,#1c1c1c 100%);
    position:relative;overflow:hidden;
    display:flex;align-items:center;justify-content:center;
    padding:0 30px;
}
.cert-header::after{
    content:'';position:absolute;
    bottom:-28px;left:-5%;
    width:110%;height:56px;
    background:#fff;
    border-radius:50% 50% 0 0;
}
.cert-header-dots{
    position:absolute;top:12px;right:50px;
    width:110px;height:50px;opacity:0.13;
    background-image:radial-gradient(circle,#fff 2px,transparent 2px);
    background-size:16px 16px;
}
.cert-header-dots-left{
    position:absolute;top:12px;left:190px;
    width:80px;height:50px;opacity:0.08;
    background-image:radial-gradient(circle,#fff 2px,transparent 2px);
    background-size:16px 16px;
}
.cert-logo-box{
    width:160px;height:90px;
    background:transparent;border:none;box-shadow:none;
    display:flex;align-items:center;justify-content:center;
    overflow:hidden;flex-shrink:0;
    position:relative;z-index:5;
    margin-bottom:15px;
}
.cert-logo-box img{
    width:100%;height:100%;
    object-fit:contain;display:block;
}

/* ══ CUERPO ══ */
.cert-body{
    padding:30px 60px 22px;
    text-align:center;
    position:relative;z-index:2;
}

.cert-corner{
    position:absolute;width:30px;height:30px;
    z-index:3;opacity:0.35;
}
.cert-corner-tl{top:20px;left:20px;border-top:2px solid #000;border-left:2px solid #000;}
.cert-corner-tr{top:20px;right:20px;border-top:2px solid #000;border-right:2px solid #000;}
.cert-corner-bl{bottom:20px;left:20px;border-bottom:2px solid #000;border-left:2px solid #000;}
.cert-corner-br{bottom:20px;right:20px;border-bottom:2px solid #000;border-right:2px solid #000;}

.cert-title{
    font-family:'Playfair Display',serif;
    font-size:2.3rem;font-weight:800;letter-spacing:.38em;
    text-transform:uppercase;color:#000;
    position:relative;display:inline-block;
    margin-bottom:0;
}
.cert-title::after{
    content:'';position:absolute;bottom:-5px;left:50%;
    transform:translateX(-50%);width:50px;height:2.5px;
    background:linear-gradient(90deg,#555,#000,#555);
}
.cert-subtitle{
    font-family:'Playfair Display',serif;
    font-size:.88rem;font-style:italic;color:#555;
    margin-top:10px;margin-bottom:6px;letter-spacing:.1em;
}
.cert-divider{
    display:flex;align-items:center;justify-content:center;
    gap:12px;margin:6px auto 10px;max-width:340px;
}
.cert-divider-line{flex:1;height:1px;background:linear-gradient(90deg,transparent,#bbb 50%,transparent);}
.cert-divider-dot{
    width:5px;height:5px;border-radius:50%;
    background:#bbb;flex-shrink:0;
}
.cert-banner{
    display:inline-block;
    background:linear-gradient(135deg,#0a0a0a 0%,#1c1c1c 100%);
    color:#fff;
    padding:8px 36px 8px 44px;margin-bottom:10px;
    font-size:.68rem;font-weight:600;letter-spacing:.08em;
    border-radius:5px;position:relative;
    box-shadow:0 4px 14px rgba(0,0,0,0.22);
}
.cert-banner::before{
    content:'';position:absolute;inset:0;
    background:linear-gradient(135deg,transparent,rgba(255,255,255,0.07));
    border-radius:5px;pointer-events:none;
}
.cert-banner::after{
    content:'✦';position:absolute;left:16px;top:50%;
    transform:translateY(-50%);
    color:rgba(255,255,255,0.45);font-size:.78rem;
}

/* ── NOMBRE: Cormorant Garamond itálica, elegante ── */
.cert-name{
    font-family:'Cormorant Garamond', Georgia, serif;
    font-size:3.4rem;
    font-weight:600;
    font-style:italic;
    color:#000;
    margin-bottom:8px;
    line-height:1.2;
    display:block;
    letter-spacing:.02em;
}

.cert-description{
    font-size:.63rem;color:#555;line-height:1.65;
    max-width:520px;margin:0 auto 8px;
}
.cert-section-sep{
    width:60px;height:1px;
    background:linear-gradient(90deg,transparent,#ccc,transparent);
    margin:6px auto;
}
.cert-course-container{margin:6px auto;max-width:580px;}
.cert-course-label{
    font-size:.48rem;font-weight:800;text-transform:uppercase;
    letter-spacing:.18em;color:#999;margin-bottom:5px;
}
.cert-course{
    font-family:'Playfair Display',serif;
    font-size:1.2rem;font-weight:700;color:#000;
    padding:10px 26px;
    border:2px solid #ccc;border-radius:6px;
    background:linear-gradient(135deg,#fafafa,#f4f4f4);
    position:relative;
    box-shadow:0 3px 10px rgba(0,0,0,0.07);
}
.cert-course::before{
    content:'';position:absolute;top:-2px;left:20px;right:20px;
    height:2px;background:linear-gradient(90deg,#666,#000,#666);
}

/* ══ VALIDACIÓN ══ */
.cert-validation{
    display:grid;
    grid-template-columns:1fr 120px 1fr;
    align-items:center;
    gap:24px;
    margin-top:14px;
    padding-top:14px;
    border-top:1.5px solid #ddd;
}
.cert-info-item{text-align:center;}
.cert-info-label{
    font-size:.5rem;font-weight:800;text-transform:uppercase;
    letter-spacing:.17em;color:#888;margin-bottom:5px;
}
.cert-info-line{
    width:110px;height:2px;
    background:linear-gradient(90deg,#444,#000,#444);
    margin:0 auto 6px;
}
.cert-info-value{font-size:.68rem;font-weight:700;color:#000;}
.cert-info-role{font-size:.5rem;color:#999;margin-top:2px;font-weight:600;text-transform:uppercase;letter-spacing:.08em;}
.cert-signature-line{
    width:120px;height:1px;
    background:linear-gradient(90deg,transparent,#999,transparent);
    margin:0 auto 4px;
}
.cert-signature-img{
    font-family:'Great Vibes',cursive;
    font-size:1.4rem;color:#333;
    margin-bottom:2px;
    display:block;
    line-height:1;
}

/* ── SELLO: calificación en Cinzel bold ── */
.cert-seal{
    width:115px;height:115px;border-radius:50%;
    border:6px solid #333;
    background:linear-gradient(145deg,#111 0%,#000 100%);
    display:flex;flex-direction:column;align-items:center;justify-content:center;
    position:relative;
    box-shadow:0 10px 32px rgba(0,0,0,0.35),inset 0 2px 4px rgba(255,255,255,0.08);
    margin:0 auto;
}
.cert-seal::before{
    content:'';position:absolute;inset:10px;border-radius:50%;
    border:2px dashed rgba(255,255,255,0.3);
}
.cert-seal-icon{font-size:1.5rem;color:#fff;margin-bottom:1px;}
.cert-seal-text{font-size:.4rem;font-weight:800;text-transform:uppercase;letter-spacing:.12em;color:rgba(255,255,255,0.85);line-height:1.3;}

/* ── SOLO ESTO CAMBIA: número de calificación ── */
.cert-seal-score{
    font-family:'Cinzel', serif;
    font-size:1.5rem;
    font-weight:900;
    color:#fff;
    line-height:1;
    margin:2px 0;
    letter-spacing:.04em;
}

.cert-verification{
    margin-top:12px;padding:10px 20px;
    border-radius:6px;
    background:linear-gradient(135deg,#f7f7f7,#f0f0f0);
    border:1px solid #e8e8e8;
    display:inline-flex;align-items:center;gap:12px;
    box-shadow:inset 0 1px 3px rgba(0,0,0,0.05);
}
.cert-verification-wrap{
    margin-top:12px;
    display:flex;justify-content:center;
}
.cert-qr-placeholder{
    width:38px;height:38px;
    border:2px solid #ccc;border-radius:5px;
    display:flex;align-items:center;justify-content:center;
    background:#fff;flex-shrink:0;
}
.cert-qr-placeholder i{font-size:1.1rem;color:#bbb;}
.cert-code-block{text-align:left;}
.cert-code-label{font-size:.46rem;font-weight:800;text-transform:uppercase;letter-spacing:.13em;color:#888;margin-bottom:1px;}
.cert-code-value{font-family:'Courier New',monospace;font-size:.65rem;font-weight:700;color:#000;letter-spacing:.07em;}
.cert-footer-line{
    margin-top:14px;height:5px;
    background:linear-gradient(90deg,transparent 0%,#ccc 15%,#888 35%,#555 50%,#888 65%,#ccc 85%,transparent 100%);
}

/* ══ RESPONSIVE ══ */
@media (max-width:600px){
    body{padding:15px 10px;}
    .cert-wrap{width:100%;}
    .cert-body{padding:22px 22px 18px;}
    .cert-title{font-size:1.5rem;letter-spacing:.2em;}
    .cert-name{font-size:2.4rem;}
    .cert-course{font-size:.95rem;}
    .cert-validation{grid-template-columns:1fr;gap:18px;}
    .cert-logo-box{width:120px;height:60px;}
    .cert-corner{display:none;}
}

/* ══ IMPRESIÓN / PDF ══ */
@media print{
    @page{size:A4 landscape;margin:0;}
    html,body{width:297mm;height:210mm;margin:0;padding:0;}
    body{background:#fff !important;-webkit-print-color-adjust:exact !important;print-color-adjust:exact !important;}
    .toolbar{display:none !important;}
    .cert-wrap{
        width:297mm !important;height:210mm !important;
        border-radius:0 !important;margin:0 !important;
        box-shadow:none !important;border:8px solid #fff !important;
        overflow:hidden !important;page-break-inside:avoid !important;
    }
    .cert-outer-frame{border:2px solid #000 !important;border-radius:0 !important;}
    .cert-outer-frame::after{border-color:rgba(0,0,0,0.15) !important;}
    .cert-header{background:#000 !important;-webkit-print-color-adjust:exact !important;print-color-adjust:exact !important;}
    .cert-header::after{background:#fff !important;-webkit-print-color-adjust:exact !important;print-color-adjust:exact !important;}
    .cert-logo-box img{-webkit-print-color-adjust:exact !important;print-color-adjust:exact !important;}
    .cert-banner{background:#000 !important;color:#fff !important;box-shadow:none !important;-webkit-print-color-adjust:exact !important;print-color-adjust:exact !important;}
    .cert-seal{background:#000 !important;border-color:#333 !important;box-shadow:none !important;-webkit-print-color-adjust:exact !important;print-color-adjust:exact !important;}
    .cert-seal-icon,.cert-seal-text,.cert-seal-score{color:#fff !important;-webkit-print-color-adjust:exact !important;print-color-adjust:exact !important;}
    .cert-course{background:#f5f5f5 !important;-webkit-print-color-adjust:exact !important;print-color-adjust:exact !important;}
    .cert-verification{background:#f5f5f5 !important;border-color:#ddd !important;-webkit-print-color-adjust:exact !important;print-color-adjust:exact !important;}
    .cert-info-line,.cert-title::after,.cert-course::before{background:#000 !important;-webkit-print-color-adjust:exact !important;print-color-adjust:exact !important;}
    .cert-footer-line{background:#777 !important;-webkit-print-color-adjust:exact !important;print-color-adjust:exact !important;}
    .cert-corner{opacity:0.4 !important;border-color:#000 !important;-webkit-print-color-adjust:exact !important;print-color-adjust:exact !important;}
}
</style>
</head>
<body>

<!-- TOOLBAR -->
<div class="toolbar">
    <div class="toolbar-left">
        <a href="index.php" class="tb-btn"><i class="bi bi-arrow-left"></i> Volver al Panel</a>
        <a href="mis_resultados.php" class="tb-btn"><i class="bi bi-list-check"></i> Mis Resultados</a>
    </div>
    <div class="toolbar-right">
        <button class="tb-btn" onclick="window.print()"><i class="bi bi-printer"></i> Imprimir / PDF</button>
    </div>
</div>

<!-- CERTIFICADO -->
<div class="cert-wrap" id="certificado">

    <div class="cert-outer-frame"></div>

    <div class="cert-corner cert-corner-tl"></div>
    <div class="cert-corner cert-corner-tr"></div>
    <div class="cert-corner cert-corner-bl"></div>
    <div class="cert-corner cert-corner-br"></div>

    <div class="cert-header">
        <div class="cert-header-dots"></div>
        <div class="cert-header-dots-left"></div>
        <div class="cert-logo-box">
            <img src="../img/logo.jpg?v=<?= time() ?>" alt="Logo RiAlto">
        </div>
    </div>

    <div class="cert-body">

        <h1 class="cert-title">CERTIFICADO</h1>
        <p class="cert-subtitle">De Logro</p>

        <div class="cert-divider">
            <div class="cert-divider-line"></div>
            <div class="cert-divider-dot"></div>
            <div class="cert-divider-line"></div>
        </div>

        <div class="cert-banner">Este certificado se presenta con orgullo a</div>

        <div class="cert-name"><?= htmlspecialchars($cert['nombre_usuario']) ?></div>

        <p class="cert-description">
            Por haber completado exitosamente el programa de formación profesional,
            demostrando excelencia académica y dominio excepcional de las competencias
            evaluadas en el curso de capacitación
        </p>

        <div class="cert-section-sep"></div>

        <div class="cert-course-container">
            <div class="cert-course-label">Programa de Capacitación</div>
            <div class="cert-course"><?= htmlspecialchars($cert['titulo_curso']) ?></div>
        </div>

        <div class="cert-validation">

            <div class="cert-info-item">
                <div class="cert-info-label">Fecha de Emisión</div>
                <div class="cert-info-line"></div>
                <div class="cert-info-value">
                    <?= date('d', strtotime($cert['fecha'])) ?> de <?= $fecha_mes_es ?> de <?= date('Y', strtotime($cert['fecha'])) ?>
                </div>
            </div>

            <div class="cert-seal">
                <i class="bi bi-award-fill cert-seal-icon"></i>
                <div class="cert-seal-text">Calificación</div>
                <div class="cert-seal-score"><?= round($cert['nota']) ?>%</div>
                <div class="cert-seal-text">Aprobado</div>
            </div>

            <div class="cert-info-item">
                <div class="cert-info-label">Autorizado por</div>
                <span class="cert-signature-img">RiAlto</span>
                <div class="cert-signature-line"></div>
                <div class="cert-info-role">Área de Sistemas</div>
            </div>

        </div>

        <div class="cert-verification-wrap">
            <div class="cert-verification">
                <div class="cert-qr-placeholder">
                    <i class="bi bi-qr-code"></i>
                </div>
                <div class="cert-code-block">
                    <div class="cert-code-label">Código de Verificación</div>
                    <div class="cert-code-value"><?= htmlspecialchars($cert['codigo']) ?></div>
                </div>
            </div>
        </div>

        <div class="cert-footer-line"></div>

    </div>
</div>

</body>
</html>