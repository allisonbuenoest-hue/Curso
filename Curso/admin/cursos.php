<?php
require_once "../conexion.php";
$sql    = "SELECT cursos.*, usuarios.nombre AS autor FROM cursos JOIN usuarios ON cursos.autor_id = usuarios.id_usuario";
$result = $conn->query($sql);
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Gestión de Cursos | RiAlto</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0;}
body{font-family:'Inter',sans-serif;background:#fff;color:#000;}

/* ── HEADER ── */
.header{border-bottom:3px solid #000;padding:32px 60px;}
.header-content{max-width:1400px;margin:0 auto;display:flex;justify-content:space-between;align-items:center;}
.logo h1{font-size:2.4rem;font-weight:900;letter-spacing:-.05em;}
.logo p{font-size:.62rem;color:#888;text-transform:uppercase;letter-spacing:.18em;margin-top:3px;}
.back-btn{
    display:inline-flex;align-items:center;gap:7px;
    color:#000;text-decoration:none;font-size:.68rem;font-weight:700;
    letter-spacing:.1em;text-transform:uppercase;
    padding:9px 18px;border:1px solid #ddd;transition:.15s;
}
.back-btn:hover{background:#000;color:#fff;border-color:#000;}

/* ── CONTAINER ── */
.container{max-width:1400px;margin:0 auto;padding:52px 60px 80px;}

/* ── TITLE SECTION ── */
.title-header{
    display:flex;justify-content:space-between;align-items:flex-end;
    margin-bottom:44px;padding-bottom:32px;border-bottom:1px solid #eee;
}
.title-header h2{font-size:3rem;font-weight:900;letter-spacing:-.04em;line-height:1;}
.title-header p{font-size:.78rem;color:#888;margin-top:8px;}
.btn-create{
    background:#000;color:#fff;border:2px solid #000;
    padding:14px 28px;font-size:.72rem;font-weight:700;
    text-transform:uppercase;letter-spacing:.08em;text-decoration:none;
    display:inline-flex;align-items:center;gap:8px;transition:.15s;
}
.btn-create:hover{background:#333;color:#fff;}

/* ── TABLE ── */
.table-container{border:2px solid #000;}
.table-header{
    background:#000;color:#fff;padding:16px 32px;
    display:flex;justify-content:space-between;align-items:center;
}
.table-header h3{font-size:.62rem;text-transform:uppercase;letter-spacing:.18em;font-weight:700;}
.table-header span{font-size:.62rem;color:#666;letter-spacing:.08em;}

table{width:100%;border-collapse:collapse;background:#fff;}
thead tr{border-bottom:2px solid #000;}
thead th{
    padding:16px 24px;text-align:left;
    font-size:.58rem;font-weight:800;text-transform:uppercase;
    letter-spacing:.16em;color:#888;
}
tbody tr{border-bottom:1px solid #eee;transition:.15s;}
tbody tr:hover{background:#f9f9f9;}
tbody td{padding:20px 24px;font-size:.84rem;vertical-align:middle;}

.course-title{font-weight:700;letter-spacing:-.01em;}
.course-author{color:#888;font-size:.78rem;}
.time-badge{
    display:inline-block;
    padding:4px 10px;background:#f0f0f0;
    font-size:.65rem;font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:#555;
}
.questions-badge{
    display:inline-block;
    background:#000;color:#fff;
    padding:5px 14px;font-size:.65rem;font-weight:800;letter-spacing:.08em;
}
.questions-badge.zero{background:#e0e0e0;color:#999;}

/* ── ACTIONS ── */
.actions{display:flex;gap:5px;flex-wrap:wrap;}
.btn-action{
    padding:7px 12px;border:1px solid #ddd;background:#fff;color:#333;
    text-decoration:none;font-size:.62rem;font-weight:700;
    text-transform:uppercase;letter-spacing:.06em;transition:.15s;
    display:inline-flex;align-items:center;gap:5px;
}
.btn-action:hover{background:#000;color:#fff;border-color:#000;}
.btn-action.slides{border-color:#000;color:#000;}
.btn-action.slides:hover{background:#000;color:#fff;}
.btn-action.delete{border-color:#e0e0e0;color:#999;}
.btn-action.delete:hover{background:#dc2626;color:#fff;border-color:#dc2626;}

/* ── FOOTER ── */
.table-footer{
    background:#f9f9f9;padding:14px 32px;
    border-top:2px solid #000;
    display:flex;justify-content:space-between;align-items:center;
}
.table-footer p{font-size:.62rem;color:#bbb;letter-spacing:.06em;}

/* ── EMPTY ── */
.empty-row td{text-align:center;padding:60px;color:#bbb;}
.empty-row i{font-size:2rem;display:block;margin-bottom:10px;}
.empty-row p{font-size:.78rem;}
</style>
</head>
<body>

<header class="header">
    <div class="header-content">
        <div class="logo">
            <h1>RiAlto</h1>
            <p>Sistema de Gestión</p>
        </div>
        <a href="panel.php" class="back-btn">
            <i class="bi bi-arrow-left"></i> Panel Principal
        </a>
    </div>
</header>

<main class="container">

    <div class="title-header">
        <div>
            <h2>Gestión de Cursos</h2>
            <p>Administra y supervisa todos los programas de formación</p>
        </div>
        <a href="crear_curso.php" class="btn-create">
            <i class="bi bi-plus-lg"></i> Crear Curso
        </a>
    </div>

    <div class="table-container">
        <div class="table-header">
            <h3>Cursos Registrados</h3>
        </div>

        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Título del Curso</th>
                    <th>Autor</th>
                    <th>Duración</th>
                    <th>Preguntas</th>
                    <th>Diapositivas</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
            <?php
            $num = 0;
            if ($result->num_rows === 0):
            ?>
                <tr class="empty-row">
                    <td colspan="7">
                        <i class="bi bi-inbox"></i>
                        <p>No hay cursos registrados. <a href="crear_curso.php" style="color:#000;font-weight:700;">Crear el primero</a></p>
                    </td>
                </tr>
            <?php else: while($c = $result->fetch_assoc()):
                $num++;

                // Contar preguntas
                $q    = $conn->query("SELECT COUNT(*) as total FROM preguntas WHERE curso_id=".$c['id_curso']);
                $preg = $q->fetch_assoc()['total'];

                // Contar diapositivas
                $d = $conn->prepare("SELECT COUNT(DISTINCT d.id_diapositiva) as total FROM diapositivas d LEFT JOIN curso_diapositivas cd ON d.id_diapositiva = cd.diapositiva_id WHERE d.curso_id = ? OR cd.curso_id = ?");
                $d->bind_param('ii', $c['id_curso'], $c['id_curso']);
                $d->execute();
                $diap = $d->get_result()->fetch_assoc()['total'];
                $d->close();
            ?>
                <tr>
                    <td style="color:#ccc;font-size:.68rem;font-weight:700;"><?= str_pad($num,2,'0',STR_PAD_LEFT) ?></td>
                    <td>
                        <div class="course-title"><?= htmlspecialchars($c['titulo']) ?></div>
                        <?php if (!empty($c['descripcion'])): ?>
                        <div class="course-author" style="margin-top:4px;"><?= htmlspecialchars($c['descripcion']) ?></div>
                        <?php endif; ?>
                    </td>
                    <td><?= htmlspecialchars($c['autor']) ?></td>
                    <td>
                        <?php
                            $tiempo = $c['tiempo'];
                            $fecha = strtotime($tiempo);
                            if ($fecha !== false) {
                                echo '<span class="time-badge">' . date('d/m/Y H:i', $fecha) . '</span>';
                            } else {
                                echo '<span class="time-badge">' . htmlspecialchars($tiempo) . '</span>';
                            }
                        ?>
                    </td>
                    <td>
                        <span class="questions-badge <?= $preg == 0 ? 'zero' : '' ?>">
                            <?= $preg ?>
                        </span>
                    </td>
                    <td>
                        <span class="questions-badge <?= $diap == 0 ? 'zero' : '' ?>">
                            <?= $diap ?>
                        </span>
                    </td>
                    <td>
                        <div class="actions">
                            <a href="diapositivas.php?curso=<?= $c['id_curso'] ?>" class="btn-action slides">
                                <i class="bi bi-easel2"></i> Slides
                            </a>
                            <a href="preguntas.php?id=<?= $c['id_curso'] ?>" class="btn-action">
                                <i class="bi bi-patch-question"></i> Preguntas
                            </a>
                            <a href="editar_curso.php?id=<?= $c['id_curso'] ?>" class="btn-action">
                                <i class="bi bi-pencil"></i> Editar
                            </a>
                            <a href="eliminar_curso.php?id=<?= $c['id_curso'] ?>" class="btn-action delete"
                               onclick="return confirm('¿Eliminar este curso? Esta acción no se puede deshacer.')">
                                <i class="bi bi-trash3"></i>
                            </a>
                        </div>
                    </td>
                </tr>
            <?php endwhile; endif; ?>
            </tbody>
        </table>

        <div class="table-footer">
            <p>&copy; <?= date('Y') ?> RiAlto — Sistema de Gestión</p>
            <p><?= $num ?> curso<?= $num !== 1 ? 's' : '' ?> registrado<?= $num !== 1 ? 's' : '' ?></p>
        </div>
    </div>

</main>
</body>
</html>