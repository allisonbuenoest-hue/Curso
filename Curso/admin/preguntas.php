<?php
require_once "../conexion.php";
if (!isset($_GET['id'])) die("Curso no especificado");
$curso_id = intval($_GET['id']);

$c = $conn->query("SELECT * FROM cursos WHERE id_curso=$curso_id")->fetch_assoc();
if (!$c) { header('Location: cursos.php'); exit; }

$preguntas = $conn->query("SELECT * FROM preguntas WHERE curso_id=$curso_id ORDER BY id_pregunta ASC");
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Preguntas | RiAlto</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0;}
body{background:#f5f5f5;font-family:'Inter',sans-serif;padding:40px 0;color:#111;}

/* ── HEADER ── */
.page-header{
    background:#fff;border-bottom:3px solid #000;
    padding:28px 40px;margin-bottom:32px;
}
.ph-top{display:flex;justify-content:space-between;align-items:center;max-width:1300px;margin:0 auto;}
.back-link{
    font-size:.62rem;font-weight:700;color:#999;text-decoration:none;
    letter-spacing:.1em;text-transform:uppercase;display:flex;align-items:center;gap:6px;
}
.back-link:hover{color:#000;}
.ph-title{font-size:2rem;font-weight:900;letter-spacing:-.04em;margin:10px 0 6px;}
.ph-meta{display:flex;align-items:center;gap:18px;flex-wrap:wrap;}
.ph-chip{
    display:inline-flex;align-items:center;gap:6px;
    font-size:.62rem;font-weight:700;letter-spacing:.1em;text-transform:uppercase;color:#888;
}

/* ── INTENTOS CONFIG ── */
.intentos-bar{
    background:#000;color:#fff;
    padding:14px 40px;margin-bottom:32px;
}
.intentos-inner{
    max-width:1300px;margin:0 auto;
    display:flex;align-items:center;justify-content:space-between;gap:20px;
    flex-wrap:wrap;
}
.intentos-label{
    font-size:.62rem;font-weight:700;letter-spacing:.14em;
    text-transform:uppercase;color:#aaa;
}
.intentos-form{display:flex;align-items:center;gap:10px;}
.intentos-input{
    width:70px;padding:7px 10px;text-align:center;
    border:1px solid #333;background:#111;color:#fff;
    font-size:.9rem;font-weight:700;font-family:'Inter',sans-serif;
}
.intentos-input:focus{outline:none;border-color:#fff;}
.btn-save-intentos{
    padding:7px 16px;background:#fff;color:#000;border:none;
    font-size:.62rem;font-weight:800;letter-spacing:.08em;text-transform:uppercase;
    cursor:pointer;transition:.15s;font-family:'Inter',sans-serif;
}
.btn-save-intentos:hover{background:#ddd;}

/* ── LAYOUT ── */
.layout{max-width:1300px;margin:0 auto;padding:0 40px;display:grid;grid-template-columns:380px 1fr;gap:24px;}

/* ── CARD ── */
.card{border:1px solid #e0e0e0;border-radius:0;background:#fff;border-top:3px solid #000;}
.card-head{
    background:#000;color:#fff;padding:14px 24px;
    font-size:.62rem;font-weight:700;letter-spacing:.14em;text-transform:uppercase;
    display:flex;justify-content:space-between;align-items:center;
}
.card-head span{color:#666;font-size:.6rem;}
.card-body{padding:28px 24px;}

/* ── FORM ── */
.fl{font-size:.6rem;font-weight:800;letter-spacing:.14em;text-transform:uppercase;color:#999;margin-bottom:6px;display:block;}
.form-control,.form-select{
    border:1px solid #e0e0e0;border-radius:0;padding:11px 14px;
    font-size:.84rem;background:#fafafa;font-family:'Inter',sans-serif;transition:.15s;
}
.form-control:focus,.form-select:focus{border-color:#000;box-shadow:none;background:#fff;}
.fg{margin-bottom:18px;}

/* Opciones */
.opcion-row{
    display:flex;align-items:center;gap:8px;margin-bottom:10px;
}
.opcion-row .form-control{margin-bottom:0;flex:1;}
.opcion-radio{
    width:20px;height:20px;cursor:pointer;accent-color:#000;flex-shrink:0;
}
.opcion-label{
    font-size:.58rem;font-weight:700;color:#bbb;letter-spacing:.06em;
    text-transform:uppercase;white-space:nowrap;width:55px;
}

.btn-action{
    background:#000;color:#fff;border-radius:0;padding:12px 20px;
    text-transform:uppercase;font-size:.7rem;font-weight:700;letter-spacing:.08em;
    border:2px solid #000;transition:.15s;font-family:'Inter',sans-serif;
    cursor:pointer;width:100%;display:flex;align-items:center;justify-content:center;gap:7px;
}
.btn-action:hover{background:#222;}

/* ── TABLE ── */
table{width:100%;border-collapse:collapse;}
thead th{
    padding:12px 16px;text-align:left;
    font-size:.56rem;font-weight:800;text-transform:uppercase;letter-spacing:.14em;color:#aaa;
    border-bottom:2px solid #000;background:#fafafa;
}
tbody tr{border-bottom:1px solid #f0f0f0;transition:.12s;}
tbody tr:hover{background:#fafafa;}
tbody td{padding:16px;vertical-align:middle;font-size:.84rem;}

/* Puntaje editable */
.puntaje-form{display:flex;align-items:center;gap:6px;}
.puntaje-input{
    width:58px;padding:5px 8px;text-align:center;
    border:1px solid #e0e0e0;background:#fafafa;
    font-size:.82rem;font-weight:700;font-family:'Inter',sans-serif;
}
.puntaje-input:focus{outline:none;border-color:#000;}
.btn-save-p{
    background:none;border:none;cursor:pointer;
    color:#22c55e;font-size:1.1rem;transition:.15s;padding:0;
}
.btn-save-p:hover{color:#16a34a;transform:scale(1.15);}

/* Opciones display */
.opt-item{
    display:flex;align-items:center;gap:7px;
    padding:5px 8px;font-size:.76rem;margin-bottom:3px;
}
.opt-item.ok{color:#000;font-weight:700;background:#f0fdf4;border-left:2px solid #22c55e;}
.opt-item.no{color:#bbb;}
.opt-dot{font-size:.5rem;}

.btn-del{
    color:#ddd;font-size:.68rem;font-weight:700;text-decoration:none;
    display:inline-flex;align-items:center;gap:4px;transition:.15s;
    text-transform:uppercase;letter-spacing:.04em;
}
.btn-del:hover{color:#dc2626;}

/* Número */
.q-num{font-size:.62rem;font-weight:900;color:#ddd;}

/* Empty */
.empty-table{text-align:center;padding:48px;color:#bbb;}
.empty-table i{font-size:1.8rem;display:block;margin-bottom:10px;}
.empty-table p{font-size:.78rem;}
</style>
</head>
<body>

<!-- HEADER -->
<div class="page-header">
    <div class="ph-top">
        <div>
            <a href="cursos.php" class="back-link"><i class="bi bi-arrow-left"></i> Panel de Cursos</a>
            <div class="ph-title"><?= htmlspecialchars($c['titulo']) ?></div>
            <div class="ph-meta">
                <span class="ph-chip"><i class="bi bi-collection"></i> <?= $preguntas->num_rows ?> pregunta<?= $preguntas->num_rows != 1 ? 's' : '' ?></span>
                <span class="ph-chip"><i class="bi bi-arrow-repeat"></i> <?= intval($c['intentos'] ?? 1) ?> intento<?= intval($c['intentos'] ?? 1) != 1 ? 's' : '' ?> permitido<?= intval($c['intentos'] ?? 1) != 1 ? 's' : '' ?></span>
                <span class="ph-chip"><i class="bi bi-clock"></i> <?= htmlspecialchars($c['tiempo']) ?></span>
            </div>
        </div>
        <span style="font-size:.62rem;font-weight:800;padding:8px 16px;background:#000;color:#fff;letter-spacing:.14em;text-transform:uppercase;">Editor</span>
    </div>
</div>

<!-- INTENTOS CONFIG BAR -->
<div class="intentos-bar">
    <div class="intentos-inner">
        <div>
            <div class="intentos-label">Intentos permitidos para este curso</div>
            <div style="font-size:.72rem;color:#666;margin-top:3px;">
                Número de veces que el trabajador puede rendir el examen
            </div>
        </div>
        <form action="guardar_intentos.php" method="POST" class="intentos-form">
            <input type="hidden" name="curso_id" value="<?= $curso_id ?>">
            <input type="number" name="intentos" class="intentos-input"
                   value="<?= intval($c['intentos'] ?? 1) ?>" min="1" max="10">
            <button type="submit" class="btn-save-intentos">
                <i class="bi bi-check2"></i> Guardar
            </button>
        </form>
    </div>
</div>

<!-- LAYOUT -->
<div class="layout">

    <!-- FORM NUEVA PREGUNTA -->
    <div>
        <div class="card">
            <div class="card-head">Nueva Pregunta</div>
            <div class="card-body">
                <form action="guardar_pregunta.php" method="POST">
                    <input type="hidden" name="curso_id" value="<?= $curso_id ?>">

                    <div class="fg">
                        <label class="fl">Enunciado</label>
                        <textarea name="pregunta" class="form-control" rows="3"
                                  placeholder="¿Qué desea preguntar?" required></textarea>
                    </div>

                    <div class="fg">
                        <label class="fl">Puntaje de esta pregunta</label>
                        <input type="number" name="puntaje" class="form-control"
                               value="<?= intval($c['puntaje_pregunta'] ?? 10) ?>"
                               min="1" required placeholder="Ej: 10">
                    </div>

                    <div class="fg">
                        <label class="fl">Opciones — marque la correcta</label>
                        <?php for($i=1; $i<=4; $i++): ?>
                        <div class="opcion-row">
                            <span class="opcion-label">Opción <?= $i ?></span>
                            <input type="text" name="opcion<?= $i ?>" class="form-control"
                                   placeholder="Escribe la opción..." <?= $i<=2?'required':'' ?>>
                            <input type="radio" name="respuesta_correcta" class="opcion-radio"
                                   value="<?= $i ?>" <?= $i==1?'checked':'' ?> required>
                        </div>
                        <?php endfor; ?>
                    </div>

                    <button type="submit" class="btn-action">
                        <i class="bi bi-plus-lg"></i> Guardar Pregunta
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- TABLA DE PREGUNTAS -->
    <div>
        <div class="card">
            <div class="card-head">
                <span>Banco de Preguntas</span>
                <span><?= $preguntas->num_rows ?> total</span>
            </div>
            <div style="overflow-x:auto;">
                <table>
                    <thead>
                        <tr>
                            <th width="40">#</th>
                            <th>Enunciado</th>
                            <th width="100">Puntaje</th>
                            <th width="220">Opciones</th>
                            <th width="80">Acción</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php
                    $n = 1;
                    // Re-query para tabla (la anterior ya se usó para num_rows)
                    $preguntas2 = $conn->query("SELECT * FROM preguntas WHERE curso_id=$curso_id ORDER BY id_pregunta ASC");
                    if ($preguntas2->num_rows === 0):
                    ?>
                        <tr>
                            <td colspan="5" class="empty-table">
                                <i class="bi bi-patch-question"></i>
                                <p>Aún no hay preguntas. Agrega la primera.</p>
                            </td>
                        </tr>
                    <?php else: while($p = $preguntas2->fetch_assoc()):
                        $opciones = $conn->query("SELECT * FROM opciones WHERE pregunta_id=".$p['id_pregunta']);
                    ?>
                        <tr>
                            <td class="q-num"><?= str_pad($n++,2,'0',STR_PAD_LEFT) ?></td>
                            <td style="font-weight:600;line-height:1.4;">
                                <?= htmlspecialchars($p['pregunta']) ?>
                            </td>
                            <td>
                                <form action="actualizar_puntaje_pregunta.php" method="POST" class="puntaje-form">
                                    <input type="hidden" name="id_pregunta" value="<?= $p['id_pregunta'] ?>">
                                    <input type="hidden" name="curso_id" value="<?= $curso_id ?>">
                                    <input type="number" name="nuevo_puntaje" class="puntaje-input"
                                           value="<?= intval($p['puntaje']) ?>">
                                    <button type="submit" class="btn-save-p" title="Guardar puntaje">
                                        <i class="bi bi-check2-circle"></i>
                                    </button>
                                </form>
                            </td>
                            <td>
                                <?php while($o = $opciones->fetch_assoc()): ?>
                                <div class="opt-item <?= $o['correcta']==1?'ok':'no' ?>">
                                    <i class="bi <?= $o['correcta']==1?'bi-circle-fill':'bi-circle' ?> opt-dot"></i>
                                    <?= htmlspecialchars($o['opcion']) ?>
                                </div>
                                <?php endwhile; ?>
                            </td>
                            <td>
                                <a href="eliminar_pregunta.php?id=<?= $p['id_pregunta'] ?>&curso=<?= $curso_id ?>"
                                   class="btn-del"
                                   onclick="return confirm('¿Eliminar esta pregunta?')">
                                    <i class="bi bi-trash3"></i> Borrar
                                </a>
                            </td>
                        </tr>
                    <?php endwhile; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</div><!-- /layout -->

</body>
</html>