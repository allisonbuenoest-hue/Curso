<?php
require_once "../conexion.php";
$id = intval($_GET['id']);
$c  = $conn->query("SELECT * FROM cursos WHERE id_curso=$id")->fetch_assoc();
if (!$c) { header('Location: cursos.php'); exit; }

// Obtener estudiantes asignados
$asignados = [];
$rs = $conn->prepare("SELECT id_usuario FROM curso_estudiantes WHERE curso_id = ?");
$rs->bind_param('i', $id);
$rs->execute();
$re = $rs->get_result();
while ($row = $re->fetch_assoc()) {
    $asignados[] = $row['id_usuario'];
}
$rs->close();

// Todos los estudiantes disponibles (acepta ambos roles "estudiante" y "usuario" para compatibilidad)
$alumnos = $conn->query("SELECT id_usuario, nombre, correo FROM usuarios WHERE rol IN('estudiante','usuario') ORDER BY nombre ASC");
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Editar Curso | RiAlto</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
<style>
body{background:#f5f5f5;font-family:'Inter',sans-serif;padding:48px 0;color:#111;}
.editor-card{background:#fff;max-width:560px;margin:auto;border:1px solid #ddd;border-top:3px solid #000;}
.card-head{padding:22px 32px 18px;border-bottom:1px solid #eee;}
.card-head h2{font-size:.68rem;font-weight:800;letter-spacing:.18em;text-transform:uppercase;margin:0;}
.card-head p{font-size:.72rem;color:#888;margin-top:4px;margin-bottom:0;}
.card-body{padding:28px 32px;}
.fl{font-size:.62rem;font-weight:800;letter-spacing:.14em;text-transform:uppercase;color:#999;margin-bottom:6px;display:block;}
.form-control,.form-select{border:1px solid #e0e0e0;border-radius:0;padding:11px 14px;font-size:.84rem;font-family:'Inter',sans-serif;transition:border-color .15s;}
.form-control:focus,.form-select:focus{border-color:#000;box-shadow:none;}
.fg{margin-bottom:20px;}
.card-footer-bar{padding:20px 32px;border-top:1px solid #eee;background:#fafafa;display:flex;gap:10px;}
.btn-action{background:#000;color:#fff;border-radius:0;padding:12px 20px;text-transform:uppercase;font-size:.72rem;font-weight:700;letter-spacing:.06em;border:2px solid #000;transition:.15s;font-family:'Inter',sans-serif;cursor:pointer;display:inline-flex;align-items:center;gap:6px;}
.btn-action:hover{background:#222;}
.btn-cancel{background:#fff;color:#555;border-radius:0;padding:12px 18px;font-size:.72rem;font-weight:600;border:1px solid #ddd;text-decoration:none;display:inline-flex;align-items:center;gap:6px;transition:.15s;font-family:'Inter',sans-serif;}
.btn-cancel:hover{border-color:#999;color:#000;}
</style>
</head>
<body>
<div class="editor-card">
    <div class="card-head">
        <h2>Editar Curso</h2>
        <p><?= htmlspecialchars($c['titulo']) ?></p>
    </div>
    <div class="card-body">
        <form action="actualizar_curso.php" method="POST">
            <input type="hidden" name="id" value="<?= $c['id_curso'] ?>">

            <div class="fg">
                <label class="fl">Título del Curso</label>
                <input type="text" name="titulo" class="form-control"
                       value="<?= htmlspecialchars($c['titulo']) ?>" required>
            </div>

            <div class="fg">
                <label class="fl">Descripción</label>
                <textarea name="descripcion" class="form-control" rows="4"><?= htmlspecialchars($c['descripcion']) ?></textarea>
            </div>

            <div class="fg">
                <label class="fl">Fecha y hora de inicio</label>
                <?php
                    $valorTiempo = '';
                    if (!empty($c['tiempo'])) {
                        $ts = strtotime($c['tiempo']);
                        if ($ts !== false) {
                            $valorTiempo = date('Y-m-d\TH:i', $ts);
                        }
                    }
                ?>
                <input type="datetime-local" name="tiempo" class="form-control" value="<?= htmlspecialchars($valorTiempo) ?>" required>
            </div>

            <div class="card-footer-bar" style="margin:0 -32px -28px;padding:20px 32px;">
                <button type="submit" class="btn-action flex-fill">
                    <i>&#10003;</i> Guardar Cambios
                </button>
                <a href="cursos.php" class="btn-cancel">Cancelar</a>
            </div>
        </form>
    </div>
</div>

<div class="editor-card" style="margin-top:24px;">
    <div class="card-head">
        <h2>Asignar Estudiantes</h2>
        <p>Gestiona los usuarios asignados a este curso</p>
    </div>
    <div class="card-body">
        <form action="guardar_asignacion.php" method="POST">
            <input type="hidden" name="curso_id" value="<?= $c['id_curso'] ?>">

            <div class="fg">
                <p>Selecciona los estudiantes que tendrán este curso</p>
            </div>

            <div class="fg" style="max-height:300px;overflow:auto;border:1px solid #e0e0e0;padding:10px;">
                <?php while ($u = $alumnos->fetch_assoc()): ?>
                    <div class="form-check" style="margin-bottom:8px;">
                        <input class="form-check-input" type="checkbox" name="usuarios[]" value="<?= $u['id_usuario'] ?>" id="u<?= $u['id_usuario'] ?>" <?= in_array($u['id_usuario'], $asignados) ? 'checked' : '' ?>>
                        <label class="form-check-label" for="u<?= $u['id_usuario'] ?>"><?= htmlspecialchars($u['nombre']) ?> (<?= htmlspecialchars($u['correo']) ?>)</label>
                    </div>
                <?php endwhile; ?>
            </div>

            <div class="card-footer-bar" style="margin:0 -32px -28px;padding:20px 32px;">
                <button type="submit" class="btn-action flex-fill">
                    <i>&#10003;</i> Guardar Asignación
                </button>
            </div>
        </form>
    </div>
</div>
</body>
</html>