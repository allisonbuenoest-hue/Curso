<?php
require_once "../conexion.php";
$autores     = $conn->query("SELECT id_usuario, nombre FROM usuarios WHERE rol='administrador'");
$estudiantes = $conn->query("SELECT id_usuario, nombre FROM usuarios WHERE rol='usuario'");
/* Todas las diapositivas de la biblioteca */
$todas_slides = $conn->query("SELECT id_diapositiva, titulo, color_fondo, color_texto FROM diapositivas ORDER BY id_diapositiva DESC");
$slides_arr   = [];
while ($s = $todas_slides->fetch_assoc()) $slides_arr[] = $s;
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Crear Curso | RiAlto</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0;}
body{background:#f5f5f5;font-family:'Inter',sans-serif;padding:48px 0;color:#111;}
.page-wrap{max-width:720px;margin:auto;}

/* CARD */
.card-section{background:#fff;border:1px solid #ddd;border-top:3px solid #000;margin-bottom:0;}
.card-section+.card-section{border-top:none;}
.cs-header{padding:22px 32px 18px;border-bottom:1px solid #eee;display:flex;align-items:center;justify-content:space-between;}
.cs-title{font-size:.68rem;font-weight:800;letter-spacing:.18em;text-transform:uppercase;}
.cs-sub{font-size:.72rem;color:#888;margin-top:2px;}
.cs-body{padding:28px 32px;}

/* FIELDS */
.field-group{margin-bottom:20px;}
.field-label{font-size:.62rem;font-weight:800;letter-spacing:.14em;text-transform:uppercase;color:#999;margin-bottom:6px;display:block;}
.form-control,.form-select{border:1px solid #e0e0e0;border-radius:0;padding:11px 14px;font-size:.84rem;font-family:'Inter',sans-serif;transition:border-color .15s;}
.form-control:focus,.form-select:focus{border-color:#000;box-shadow:none;}

/* TRABAJADORES */
.estudiantes-box{max-height:160px;overflow-y:auto;border:1px solid #e0e0e0;padding:12px 16px;background:#fafafa;}
.form-check-label{font-size:.82rem;color:#444;}
.form-check-input:checked{background-color:#000;border-color:#000;}

/* =============================================
   SELECTOR DE DIAPOSITIVAS (nuevo)
   ============================================= */
.slides-library-header{
    display:flex;align-items:center;justify-content:space-between;
    margin-bottom:14px;
}
.slides-library-header .count-badge{
    font-size:.62rem;font-weight:700;padding:3px 10px;
    background:#000;color:#fff;letter-spacing:.06em;
}
.slides-search{
    border:1px solid #e0e0e0;padding:9px 14px;font-size:.82rem;
    font-family:'Inter',sans-serif;width:100%;margin-bottom:12px;border-radius:0;
}
.slides-search:focus{outline:none;border-color:#000;}

.slides-grid{
    display:grid;grid-template-columns:repeat(auto-fill,minmax(180px,1fr));
    gap:10px;max-height:320px;overflow-y:auto;
    border:1px solid #e0e0e0;padding:12px;background:#fafafa;
}
.slides-grid::-webkit-scrollbar{width:4px;}
.slides-grid::-webkit-scrollbar-thumb{background:#ccc;border-radius:2px;}

.slide-card-select{
    position:relative;border:2px solid #e0e0e0;
    cursor:pointer;transition:border-color .15s,transform .15s;
    border-radius:4px;overflow:hidden;user-select:none;
}
.slide-card-select:hover{border-color:#999;transform:translateY(-2px);}
.slide-card-select.selected{border-color:#000;box-shadow:0 0 0 1px #000;}

.slide-card-select input[type="checkbox"]{
    position:absolute;top:8px;left:8px;
    width:16px;height:16px;accent-color:#000;cursor:pointer;z-index:2;
}
.slide-preview{
    width:100%;height:90px;display:flex;flex-direction:column;
    justify-content:center;padding:10px 10px 10px 28px;
}
.slide-preview-title{
    font-size:.72rem;font-weight:700;
    overflow:hidden;text-overflow:ellipsis;white-space:nowrap;
    margin-bottom:3px;
}
.slide-preview-num{
    font-size:.6rem;font-weight:600;letter-spacing:.06em;
    text-transform:uppercase;opacity:.5;
}

.check-overlay{
    position:absolute;top:0;right:0;
    width:24px;height:24px;background:#000;
    display:none;align-items:center;justify-content:center;
}
.slide-card-select.selected .check-overlay{display:flex;}
.check-overlay i{color:#fff;font-size:.7rem;}

/* Orden arrastrable */
.selected-order{
    margin-top:14px;border:1px solid #e0e0e0;
    background:#fff;
}
.selected-order-header{
    background:#000;color:#fff;padding:8px 14px;
    font-size:.62rem;font-weight:700;letter-spacing:.12em;text-transform:uppercase;
    display:flex;align-items:center;justify-content:space-between;
}
.order-list{list-style:none;padding:0;margin:0;}
.order-item{
    display:flex;align-items:center;gap:8px;padding:8px 14px;
    border-bottom:1px solid #f0f0f0;font-size:.8rem;
    cursor:grab;transition:background .1s;
}
.order-item:last-child{border-bottom:none;}
.order-item:hover{background:#f9f9f9;}
.order-item:active{cursor:grabbing;}
.order-num{font-size:.65rem;font-weight:700;color:#ccc;min-width:20px;}
.order-name{flex:1;font-weight:600;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;}
.order-grip{color:#ccc;font-size:.9rem;}
.order-remove{color:#ccc;cursor:pointer;font-size:.8rem;padding:2px;transition:color .1s;}
.order-remove:hover{color:#dc2626;}

.empty-lib{
    text-align:center;padding:40px;color:#ccc;
    grid-column:1/-1;
}
.empty-lib i{font-size:2rem;display:block;margin-bottom:8px;}
.empty-lib a{color:#000;font-weight:700;text-decoration:none;}

/* BOTONES FINALES */
.form-footer{padding:24px 32px;border-top:1px solid #eee;background:#fafafa;display:flex;gap:10px;}
.btn-action{background:#000;color:#fff;border-radius:0;padding:13px 22px;text-transform:uppercase;font-size:.72rem;font-weight:700;letter-spacing:.06em;border:2px solid #000;transition:.15s;font-family:'Inter',sans-serif;cursor:pointer;display:inline-flex;align-items:center;gap:7px;}
.btn-action:hover{background:#222;}
.btn-cancel{background:#fff;color:#555;border-radius:0;padding:13px 18px;font-size:.72rem;font-weight:600;letter-spacing:.04em;border:1px solid #ddd;text-decoration:none;display:inline-flex;align-items:center;gap:6px;transition:.15s;font-family:'Inter',sans-serif;cursor:pointer;}
.btn-cancel:hover{border-color:#999;color:#000;}

/* Sortable dragging */
.order-item.sortable-ghost{opacity:.4;background:#f0f0f0;}
</style>
</head>
<body>
<div class="page-wrap">
<form action="guardar_curso.php" method="POST" enctype="multipart/form-data" id="formCurso">

    <!-- SECCIÓN 1: Datos del curso -->
    <div class="card-section">
        <div class="cs-header">
            <div>
                <div class="cs-title">Crear Nuevo Curso</div>
                <div class="cs-sub">Completa los datos del programa de formación</div>
            </div>
        </div>
        <div class="cs-body">

            <div class="field-group">
                <label class="field-label">Título del Curso</label>
                <input type="text" name="titulo" class="form-control"
                       placeholder="Ej: Seguridad Industrial Nivel 1" required>
            </div>

            <div class="field-group">
                <label class="field-label">Descripción</label>
                <textarea name="descripcion" class="form-control" rows="3"
                          placeholder="Describe el contenido del curso..."></textarea>
            </div>

            <div class="field-group">
                <label class="field-label">Autor</label>
                <select name="autor" class="form-select" required>
                    <option value="">Seleccionar autor</option>
                    <?php while($a=$autores->fetch_assoc()): ?>
                        <option value="<?= $a['id_usuario'] ?>"><?= htmlspecialchars($a['nombre']) ?></option>
                    <?php endwhile; ?>
                </select>
            </div>

            <div class="field-group">
                <label class="field-label">Asignar Trabajadores</label>
                <input type="text" id="buscarEstudiante" class="form-control"
                       placeholder="Buscar por nombre..." style="margin-bottom:8px;">
                <div class="estudiantes-box">
                    <?php while($e=$estudiantes->fetch_assoc()): ?>
                        <div class="form-check estudiante-item mb-1">
                            <input class="form-check-input" type="checkbox"
                                   name="estudiantes[]" value="<?= $e['id_usuario'] ?>"
                                   id="est<?= $e['id_usuario'] ?>">
                            <label class="form-check-label" for="est<?= $e['id_usuario'] ?>">
                                <?= htmlspecialchars($e['nombre']) ?>
                            </label>
                        </div>
                    <?php endwhile; ?>
                </div>
            </div>

            <div class="field-group mb-0">
                <label class="field-label">Fecha y hora de inicio</label>
                <input type="datetime-local" name="tiempo" class="form-control" required>
                <small style="color:#888;">Selecciona la fecha y hora de inicio del curso (formato calendario).</small>
            </div>

        </div>
    </div>

    <!-- SECCIÓN 2: Diapositivas de la biblioteca -->
    <div class="card-section">
        <div class="cs-header">
            <div>
                <div class="cs-title">Diapositivas del Curso</div>
                <div class="cs-sub">Selecciona el material de la biblioteca global</div>
            </div>
            <a href="diapositivas.php" target="_blank"
               style="font-size:.62rem;font-weight:700;color:#000;text-decoration:none;letter-spacing:.08em;text-transform:uppercase;display:flex;align-items:center;gap:5px;border:1px solid #ddd;padding:6px 12px;transition:.15s;"
               onmouseover="this.style.background='#000';this.style.color='#fff'"
               onmouseout="this.style.background='#fff';this.style.color='#000'">
                <i class="bi bi-box-arrow-up-right"></i> Gestionar biblioteca
            </a>
        </div>
        <div class="cs-body">

            <?php if (empty($slides_arr)): ?>
                <div style="text-align:center;padding:32px;color:#bbb;border:1px dashed #e0e0e0;">
                    <i class="bi bi-easel" style="font-size:2rem;display:block;margin-bottom:10px;"></i>
                    <p style="font-size:.8rem;">No hay diapositivas en la biblioteca aún.</p>
                    <a href="diapositivas.php" target="_blank"
                       style="display:inline-block;margin-top:12px;background:#000;color:#fff;padding:8px 18px;font-size:.72rem;font-weight:700;text-decoration:none;">
                        <i class="bi bi-plus"></i> Crear diapositivas
                    </a>
                </div>
            <?php else: ?>

                <div class="slides-library-header">
                    <div style="font-size:.78rem;color:#666;">
                        Haz clic en las diapositivas para incluirlas en el curso
                    </div>
                    <span class="count-badge" id="countBadge">0 seleccionadas</span>
                </div>

                <input type="text" class="slides-search" id="slideSearch"
                       placeholder="Buscar diapositiva por título...">

                <div class="slides-grid" id="slidesGrid">
                    <?php foreach ($slides_arr as $i => $s): ?>
                    <div class="slide-card-select" data-id="<?= $s['id_diapositiva'] ?>"
                         data-title="<?= htmlspecialchars($s['titulo']??'Sin título') ?>"
                         onclick="toggleSlide(this)">
                        <input type="checkbox" name="diapositivas_seleccionadas[]"
                               value="<?= $s['id_diapositiva'] ?>"
                               id="sl<?= $s['id_diapositiva'] ?>"
                               onclick="event.stopPropagation()">
                        <div class="slide-preview"
                             style="background:<?= htmlspecialchars($s['color_fondo']??'#ffffff') ?>">
                            <div class="slide-preview-title"
                                 style="color:<?= htmlspecialchars($s['color_texto']??'#111') ?>">
                                <?= htmlspecialchars($s['titulo']??'Sin título') ?>
                            </div>
                            <div class="slide-preview-num"
                                 style="color:<?= htmlspecialchars($s['color_texto']??'#111') ?>">
                                #<?= str_pad($s['id_diapositiva'],4,'0',STR_PAD_LEFT) ?>
                            </div>
                        </div>
                        <div class="check-overlay"><i class="bi bi-check-lg"></i></div>
                    </div>
                    <?php endforeach; ?>
                </div>

                <!-- Lista ordenable de seleccionadas -->
                <div class="selected-order" id="orderBox" style="display:none;">
                    <div class="selected-order-header">
                        <span>Orden en el curso</span>
                        <span style="opacity:.6;font-weight:400">Arrastra para reordenar</span>
                    </div>
                    <ul class="order-list" id="orderList"></ul>
                </div>

                <!-- Input oculto con el orden final -->
                <input type="hidden" name="diapositivas_orden" id="diapositivasOrden" value="">

            <?php endif; ?>
        </div>
    </div>

    <!-- FOOTER -->
    <div class="form-footer">
        <button type="submit" class="btn-cancel" style="flex:1;justify-content:center;"
                onclick="prepareOrder()">
            <i class="bi bi-floppy2"></i> Guardar Curso
        </button>
        <button type="submit" class="btn-action flex-fill"
                onclick="prepareOrder(); document.getElementById('formAction').value='crear'">
            <i class="bi bi-patch-question"></i> Crear Curso + Examen
        </button>
        <a href="cursos.php" class="btn-cancel">
            <i class="bi bi-x"></i> Cancelar
        </a>
    </div>

    <input type="hidden" name="accion" id="formAction" value="guardar">
</form>
</div>

<script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.0/Sortable.min.js"></script>
<script>
/* ── Estado ── */
const selected = new Map(); /* id → {id, title} */

function toggleSlide(card) {
    const id    = parseInt(card.dataset.id);
    const title = card.dataset.title;
    const cb    = card.querySelector('input[type="checkbox"]');

    if (card.classList.contains('selected')) {
        card.classList.remove('selected');
        cb.checked = false;
        selected.delete(id);
    } else {
        card.classList.add('selected');
        cb.checked = true;
        selected.set(id, {id, title});
    }
    renderOrder();
    updateCount();
}

function renderOrder() {
    const list  = document.getElementById('orderList');
    const box   = document.getElementById('orderBox');
    const items = [...selected.values()];

    if (items.length === 0) { box.style.display='none'; list.innerHTML=''; return; }
    box.style.display='block';

    list.innerHTML = items.map((s,i) => `
        <li class="order-item" data-id="${s.id}">
            <span class="order-num">${String(i+1).padStart(2,'0')}</span>
            <i class="bi bi-grip-vertical order-grip"></i>
            <span class="order-name">${s.title}</span>
            <i class="bi bi-x order-remove" onclick="removeSlide(${s.id})"></i>
        </li>
    `).join('');

    /* Actualizar números después de render */
    updateNumbers();
}

function updateNumbers() {
    document.querySelectorAll('.order-item').forEach((li,i) => {
        li.querySelector('.order-num').textContent = String(i+1).padStart(2,'0');
    });
}

function removeSlide(id) {
    selected.delete(id);
    /* Desmarcar card */
    const card = document.querySelector(`.slide-card-select[data-id="${id}"]`);
    if (card) { card.classList.remove('selected'); card.querySelector('input').checked=false; }
    renderOrder(); updateCount();
}

function updateCount() {
    const el = document.getElementById('countBadge');
    if (el) el.textContent = `${selected.size} seleccionada${selected.size!==1?'s':''}`;
}

/* Sortable en la lista de orden */
document.addEventListener('DOMContentLoaded', () => {
    const list = document.getElementById('orderList');
    if (!list) return;
    Sortable.create(list, {
        handle: '.order-grip',
        animation: 150,
        ghostClass: 'sortable-ghost',
        onEnd() {
            /* Reordenar el Map según el DOM */
            const newOrder = new Map();
            list.querySelectorAll('.order-item').forEach(li => {
                const id = parseInt(li.dataset.id);
                if (selected.has(id)) newOrder.set(id, selected.get(id));
            });
            selected.clear();
            newOrder.forEach((v,k) => selected.set(k,v));
            updateNumbers();
        }
    });
});

/* Buscador de slides */
document.getElementById('slideSearch')?.addEventListener('input', function(){
    const f = this.value.toLowerCase();
    document.querySelectorAll('.slide-card-select').forEach(card => {
        card.style.display = card.dataset.title.toLowerCase().includes(f) ? 'block' : 'none';
    });
});

/* Buscador de trabajadores */
document.getElementById('buscarEstudiante')?.addEventListener('keyup', function(){
    const f = this.value.toLowerCase();
    document.querySelectorAll('.estudiante-item').forEach(el => {
        el.style.display = el.textContent.toLowerCase().includes(f) ? 'block' : 'none';
    });
});

/* Preparar orden antes del submit */
function prepareOrder() {
    const ids = [];
    const list = document.getElementById('orderList');
    if (list) {
        list.querySelectorAll('.order-item').forEach(li => ids.push(li.dataset.id));
    } else {
        /* Sin ordenación, usar el orden del Map */
        selected.forEach((v,k) => ids.push(k));
    }
    document.getElementById('diapositivasOrden').value = ids.join(',');
}
</script>
</body>
</html>