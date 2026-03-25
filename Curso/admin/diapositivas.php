<?php
require_once "../conexion.php";

/*
 * BIBLIOTECA GLOBAL DE DIAPOSITIVAS
 * curso_id puede ser NULL → diapositiva libre (no asignada a ningún curso)
 * Si se pasa ?curso=X el editor filtra por ese curso (vista de gestión del curso)
 */

$curso_id     = isset($_GET['curso']) ? intval($_GET['curso']) : null;
$cursos       = $conn->query("SELECT id_curso, titulo FROM cursos ORDER BY titulo ASC");

/* Lista de diapositivas: si hay curso filtra, si no muestra todas */
$slides_lista = [];
if ($curso_id) {
    /* Slides asignadas a este curso (tabla pivot) + slides con curso_id directo */
    $stmt = $conn->prepare(
        "SELECT DISTINCT d.* FROM diapositivas d
         LEFT JOIN curso_diapositivas cd ON cd.diapositiva_id = d.id_diapositiva
         WHERE d.curso_id = ? OR cd.curso_id = ?
         ORDER BY COALESCE(cd.orden, d.orden, d.id_diapositiva) ASC"
    );
    $stmt->bind_param("ii", $curso_id, $curso_id);
    $stmt->execute();
    $r = $stmt->get_result();
    while ($row = $r->fetch_assoc()) $slides_lista[] = $row;
    $stmt->close();
} else {
    /* Todas las diapositivas de la biblioteca */
    $r = $conn->query("SELECT * FROM diapositivas ORDER BY id_diapositiva DESC");
    while ($row = $r->fetch_assoc()) $slides_lista[] = $row;
}

$slide_id     = isset($_GET['slide']) ? intval($_GET['slide']) : 0;
$slide_actual = null;
foreach ($slides_lista as $s) {
    if ($s['id_diapositiva'] == $slide_id) { $slide_actual = $s; break; }
}
if (!$slide_actual && count($slides_lista) > 0) {
    $slide_actual = $slides_lista[0];
    $slide_id     = $slide_actual['id_diapositiva'];
}

$posiciones = [];
if ($slide_actual && !empty($slide_actual['posiciones']))
    $posiciones = json_decode($slide_actual['posiciones'], true) ?: [];

$pos = [
    'title' => $posiciones['title'] ?? ['x'=>56,  'y'=>62,  'w'=>520, 'h'=>'auto'],
    'body'  => $posiciones['body']  ?? ['x'=>56,  'y'=>170, 'w'=>440, 'h'=>'auto'],
    'img'   => $posiciones['img']   ?? ['x'=>560, 'y'=>50,  'w'=>220, 'h'=>220],
];

$estilos = [];
if ($slide_actual && !empty($slide_actual['estilos']))
    $estilos = json_decode($slide_actual['estilos'], true) ?: [];

$est = [
    'title' => $estilos['title'] ?? ['fontFamily'=>'Syne',    'fontSize'=>'32', 'bold'=>true,  'italic'=>false, 'underline'=>false, 'align'=>'left'],
    'body'  => $estilos['body']  ?? ['fontFamily'=>'DM Sans', 'fontSize'=>'16', 'bold'=>false, 'italic'=>false, 'underline'=>false, 'align'=>'left'],
];

/* Nombre del curso activo */
$curso_nombre = '';
if ($curso_id) {
    $rc = $conn->prepare("SELECT titulo FROM cursos WHERE id_curso=?");
    $rc->bind_param("i", $curso_id);
    $rc->execute();
    $curso_nombre = $rc->get_result()->fetch_assoc()['titulo'] ?? '';
    $rc->close();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Biblioteca de Diapositivas | RiAlto</title>
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&family=DM+Sans:ital,wght@0,300;0,400;0,500;0,600;1,400&family=Playfair+Display:ital,wght@0,700;1,700&family=Space+Mono:wght@400;700&family=Nunito:wght@400;600;700&family=Raleway:wght@400;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
<link rel="stylesheet" href="https://code.jquery.com/ui/1.13.2/themes/base/jquery-ui.css">
<style>
:root {
    --bg-deep:    #0c0e12;
    --bg-surface: #141720;
    --bg-raised:  #1c2030;
    --bg-hover:   #232840;
    --border:     #252a3a;
    --border-hi:  #353c55;
    --accent:     #6c63ff;
    --accent-dim: rgba(108,99,255,.12);
    --text-hi:    #eef0f8;
    --text-mid:   #7e8aaa;
    --text-lo:    #404869;
    --green:      #34d399;
    --red:        #f87171;
    --amber:      #fbbf24;
    --nav-h:      52px;
}
*, *::before, *::after { box-sizing:border-box; margin:0; padding:0; }
html, body { height:100%; overflow:hidden; }
body { background:var(--bg-deep); font-family:'DM Sans',sans-serif; color:var(--text-hi); font-size:14px; }

.app { display:flex; flex-direction:column; height:100vh; }
.ws  { display:flex; flex:1; overflow:hidden; }

/* NAV */
.nav {
    height:var(--nav-h); background:var(--bg-surface);
    border-bottom:1px solid var(--border);
    display:flex; align-items:center; justify-content:space-between;
    padding:0 16px; gap:12px; flex-shrink:0; z-index:300;
}
.brand { font-family:'Syne',sans-serif; font-weight:800; font-size:1rem;
         color:var(--text-hi); text-decoration:none; display:flex; align-items:center; gap:8px; }
.brand em { color:var(--accent); font-style:normal; }

/* Breadcrumb del curso activo */
.curso-ctx {
    display:flex; align-items:center; gap:8px; font-size:.75rem;
    color:var(--text-mid); padding:4px 10px; background:var(--bg-raised);
    border:1px solid var(--border-hi); border-radius:20px;
}
.curso-ctx strong { color:var(--amber); }
.curso-ctx a { color:var(--text-mid); text-decoration:none; }
.curso-ctx a:hover { color:var(--red); }

.btn { display:inline-flex; align-items:center; gap:5px; padding:5px 13px; border-radius:8px;
       font-size:.78rem; font-weight:600; cursor:pointer; border:1px solid transparent;
       transition:.18s; font-family:'DM Sans',sans-serif; white-space:nowrap; }
.btn-ghost  { background:transparent; border-color:var(--border-hi); color:var(--text-mid); }
.btn-ghost:hover { background:var(--bg-hover); color:var(--text-hi); }
.btn-accent { background:var(--accent); color:#fff; }
.btn-accent:hover { filter:brightness(1.15); }
.btn-red    { background:transparent; border-color:rgba(248,113,113,.35); color:var(--red); }
.btn-red:hover { background:rgba(248,113,113,.1); }

.save-st { font-size:.73rem; font-weight:600; padding:4px 10px; border-radius:20px;
           display:none; align-items:center; gap:5px; }
.save-st.saving { display:flex; background:rgba(255,255,255,.05); color:var(--text-mid); }
.save-st.saved  { display:flex; background:rgba(52,211,153,.1);   color:var(--green); }
.save-st.err    { display:flex; background:rgba(248,113,113,.1);  color:var(--red); }

/* TOOLBAR */
.ltb { width:58px; background:var(--bg-surface); border-right:1px solid var(--border);
       display:flex; flex-direction:column; align-items:center;
       padding:14px 0; gap:4px; flex-shrink:0; }
.tb-btn { width:40px; height:40px; border-radius:9px; display:flex; align-items:center;
          justify-content:center; color:var(--text-lo); cursor:pointer; transition:.18s;
          border:1px solid transparent; background:transparent; position:relative; font-size:1rem; }
.tb-btn:hover  { background:var(--bg-hover); color:var(--text-hi); border-color:var(--border-hi); }
.tb-btn.active { color:var(--accent); background:var(--accent-dim); border-color:rgba(108,99,255,.4); }
.tb-sep { width:26px; height:1px; background:var(--border); margin:4px 0; }
.tb-btn::after {
    content:attr(data-tip); position:absolute; left:calc(100% + 8px); top:50%;
    transform:translateY(-50%); background:var(--bg-raised); color:var(--text-hi);
    font-size:.68rem; font-weight:600; padding:3px 7px; border-radius:6px;
    border:1px solid var(--border-hi); white-space:nowrap; pointer-events:none;
    opacity:0; transition:opacity .15s; z-index:999;
}
.tb-btn:hover::after { opacity:1; }

/* CANVAS */
.canvas-area {
    flex:1; background:var(--bg-deep);
    background-image:radial-gradient(var(--border) 1px, transparent 1px);
    background-size:26px 26px;
    display:flex; flex-direction:column; align-items:center; justify-content:center;
    padding:28px; overflow:hidden; position:relative;
}
.empty-state { text-align:center; color:var(--text-lo); pointer-events:none; }
.empty-state i { font-size:2.4rem; display:block; margin-bottom:10px; }
.empty-state p { font-size:.82rem; }
.empty-state a { color:var(--accent); text-decoration:none; font-weight:600; }

.slide-frame {
    width:854px; height:480px; position:relative;
    box-shadow:0 20px 70px rgba(0,0,0,.75), 0 0 0 1px rgba(255,255,255,.04);
    border-radius:5px; overflow:hidden; flex-shrink:0;
    transition:box-shadow .25s; user-select:none;
}
.slide-frame.sel-frame { box-shadow:0 20px 70px rgba(0,0,0,.75), 0 0 0 2px var(--accent); }

.el {
    position:absolute; cursor:default; padding:4px 6px;
    border:1.5px solid transparent; border-radius:4px; outline:none; transition:border-color .12s;
}
.el:hover { border-color:rgba(108,99,255,.4); cursor:move; }
.el.sel   { border-color:var(--accent) !important; cursor:move; }
.el.sel::before { content:''; position:absolute; inset:-5px; border:1.5px dashed rgba(108,99,255,.5); border-radius:6px; pointer-events:none; }

.ui-resizable-handle { background:var(--accent) !important; border:2px solid #fff !important; width:9px !important; height:9px !important; border-radius:50% !important; z-index:100 !important; }
.ui-resizable-se { right:-5px !important; bottom:-5px !important; }
.ui-resizable-sw { left:-5px  !important; bottom:-5px !important; }
.ui-resizable-ne { right:-5px !important; top:-5px    !important; }
.ui-resizable-nw { left:-5px  !important; top:-5px    !important; }
.ui-resizable-n,.ui-resizable-s,.ui-resizable-e,.ui-resizable-w {
    background:var(--accent) !important; border:2px solid #fff !important;
    width:9px !important; height:9px !important; border-radius:50% !important; }
.ui-resizable-n { top:-5px    !important; left:calc(50% - 4px) !important; }
.ui-resizable-s { bottom:-5px !important; left:calc(50% - 4px) !important; }
.ui-resizable-e { right:-5px  !important; top:calc(50% - 4px)  !important; }
.ui-resizable-w { left:-5px   !important; top:calc(50% - 4px)  !important; }

/* FLOAT BAR */
#floatBar {
    position:fixed; background:var(--bg-surface); border:1px solid var(--border-hi);
    border-radius:10px; padding:5px 8px; display:none; align-items:center; gap:3px;
    z-index:9999; box-shadow:0 8px 32px rgba(0,0,0,.6), 0 0 0 1px rgba(108,99,255,.15);
    flex-wrap:nowrap; user-select:none; pointer-events:auto;
}
#floatBar.show { display:flex; }
.fb-sep { width:1px; height:22px; background:var(--border-hi); margin:0 3px; flex-shrink:0; }
.fb-font-sel { background:var(--bg-raised); border:1px solid var(--border-hi); color:var(--text-hi);
               border-radius:6px; padding:4px 6px; font-size:.74rem; outline:none; cursor:pointer; width:120px; flex-shrink:0; }
.fb-size { background:var(--bg-raised); border:1px solid var(--border-hi); color:var(--text-hi);
           border-radius:6px; padding:4px 6px; font-size:.74rem; width:52px; outline:none; text-align:center; }
.fb-btn { width:28px; height:28px; border-radius:6px; display:flex; align-items:center;
          justify-content:center; cursor:pointer; color:var(--text-mid); border:none;
          background:transparent; transition:.15s; font-size:.85rem; flex-shrink:0; }
.fb-btn:hover { background:var(--bg-hover); color:var(--text-hi); }
.fb-btn.on    { background:var(--accent-dim); color:var(--accent); }
.fb-color { width:24px; height:24px; border-radius:5px; border:1px solid var(--border-hi); cursor:pointer; padding:0; flex-shrink:0; }
.align-group { display:flex; gap:1px; }

/* NAV ROW */
.nav-row { display:flex; align-items:center; gap:10px; margin-top:16px; }
.nav-c { width:30px; height:30px; border-radius:50%; background:var(--bg-surface);
         border:1px solid var(--border-hi); color:var(--text-mid); display:flex;
         align-items:center; justify-content:center; cursor:pointer; transition:.15s; font-size:.8rem; }
.nav-c:hover    { background:var(--bg-hover); color:var(--text-hi); }
.nav-c:disabled { opacity:.3; cursor:not-allowed; }
.page-ind { font-size:.73rem; font-weight:600; color:var(--text-mid); min-width:52px; text-align:center; }

/* RIGHT PANEL */
.rpanel { width:292px; background:var(--bg-surface); border-left:1px solid var(--border);
          display:flex; flex-direction:column; overflow:hidden; flex-shrink:0; }
.rp-head { padding:14px 16px 11px; border-bottom:1px solid var(--border);
           display:flex; align-items:center; justify-content:space-between; flex-shrink:0; }
.rp-title { font-family:'Syne',sans-serif; font-size:.72rem; font-weight:700;
            text-transform:uppercase; letter-spacing:.1em; color:var(--text-lo); }
.rp-tabs { display:flex; border-bottom:1px solid var(--border); flex-shrink:0; }
.rp-tab { flex:1; padding:8px; text-align:center; font-size:.73rem; font-weight:600;
          color:var(--text-lo); cursor:pointer; border-bottom:2px solid transparent; transition:.15s; }
.rp-tab:hover { color:var(--text-mid); }
.rp-tab.on    { color:var(--accent); border-bottom-color:var(--accent); }
.rp-body { flex:1; overflow-y:auto; padding:14px 16px; }
.rp-body::-webkit-scrollbar { width:3px; }
.rp-body::-webkit-scrollbar-thumb { background:var(--border-hi); border-radius:3px; }

.fl { font-size:.65rem; font-weight:700; color:var(--text-lo); text-transform:uppercase; letter-spacing:.1em; margin-bottom:5px; }
.fi { width:100%; background:var(--bg-raised); border:1px solid var(--border-hi); color:var(--text-hi);
      border-radius:8px; padding:7px 10px; font-size:.82rem; font-family:'DM Sans',sans-serif;
      outline:none; transition:border-color .15s; resize:vertical; }
.fi:focus { border-color:var(--accent); background:#1e2235; }
.fb-blk { margin-bottom:14px; }
.color-row { display:flex; gap:8px; }
.color-item { flex:1; }
.cswatch { width:100%; height:36px; border-radius:8px; border:1px solid var(--border-hi); cursor:pointer; padding:0; transition:border-color .15s; }
.cswatch:hover { border-color:var(--accent); }
.fzone { border:1.5px dashed var(--border-hi); border-radius:8px; padding:14px; text-align:center; cursor:pointer; transition:.2s; position:relative; overflow:hidden; }
.fzone:hover { border-color:var(--accent); background:var(--accent-dim); }
.fzone input { position:absolute; inset:0; opacity:0; cursor:pointer; }
.fzone p { font-size:.72rem; color:var(--text-mid); margin-top:3px; }

/* SLIDES TAB */
.slides-tab { padding:10px; display:flex; flex-direction:column; flex:1; overflow-y:auto; }
.sl-item { background:var(--bg-raised); border:1px solid var(--border); border-radius:8px;
           padding:9px 11px; margin-bottom:7px; cursor:pointer; display:flex;
           align-items:center; gap:9px; transition:.15s; user-select:none; }
.sl-item:hover { border-color:var(--border-hi); background:var(--bg-hover); }
.sl-item.on    { border-color:var(--accent); background:var(--accent-dim); }
.sl-num  { font-family:'Syne',sans-serif; font-size:.68rem; font-weight:700; color:var(--accent); min-width:20px; }
.sl-name { flex:1; font-size:.8rem; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
.sl-grip { color:var(--text-lo); cursor:grab; }
.sl-del  { color:var(--text-lo); cursor:pointer; padding:2px 4px; border-radius:4px; transition:.12s; display:none; font-size:.82rem; }
.sl-item:hover .sl-del { display:block; }
.sl-del:hover { color:var(--red); background:rgba(248,113,113,.1); }
.add-sl { width:100%; padding:8px; background:transparent; border:1.5px dashed var(--border-hi);
          border-radius:8px; color:var(--text-mid); font-size:.78rem; font-weight:600;
          cursor:pointer; display:flex; align-items:center; justify-content:center; gap:6px;
          transition:.15s; font-family:'DM Sans',sans-serif; margin-top:4px; }
.add-sl:hover { border-color:var(--accent); color:var(--accent); background:var(--accent-dim); }

/* Asignación de cursos */
.curso-assign-list { max-height:180px; overflow-y:auto; }
.curso-assign-item { display:flex; align-items:center; gap:8px; padding:7px 0; border-bottom:1px solid var(--border); font-size:.8rem; }
.curso-assign-item:last-child { border-bottom:none; }
.curso-assign-item input[type="checkbox"] { accent-color:var(--accent); width:14px; height:14px; }

/* TOAST */
.toast-wrap { position:fixed; bottom:22px; left:50%; transform:translateX(-50%);
              z-index:9998; display:flex; flex-direction:column; align-items:center; gap:6px; pointer-events:none; }
.toast-msg  { background:var(--bg-raised); border:1px solid var(--border-hi); border-radius:20px;
              padding:7px 16px; font-size:.78rem; font-weight:500; display:flex; align-items:center;
              gap:7px; box-shadow:0 8px 28px rgba(0,0,0,.5); animation:tIn .25s ease forwards; }
.toast-msg.ok   { border-color:rgba(52,211,153,.3);  color:var(--green); }
.toast-msg.err  { border-color:rgba(248,113,113,.3); color:var(--red); }
.toast-msg.info { border-color:rgba(108,99,255,.3);  color:#a09af5; }
@keyframes tIn  { from{opacity:0;transform:translateY(8px)}  to{opacity:1;transform:translateY(0)} }
@keyframes tOut { from{opacity:1;transform:translateY(0)}     to{opacity:0;transform:translateY(8px)} }

/* MODALS */
.modal-ov  { display:none; position:fixed; inset:0; background:rgba(0,0,0,.72);
             z-index:600; align-items:center; justify-content:center; backdrop-filter:blur(4px); }
.modal-ov.open { display:flex; }
.modal-box { background:var(--bg-surface); border:1px solid var(--border-hi); border-radius:12px;
             padding:26px; width:400px; box-shadow:0 22px 55px rgba(0,0,0,.65); animation:mIn .22s ease; }
@keyframes mIn { from{transform:scale(.93);opacity:0} to{transform:scale(1);opacity:1} }
.modal-title { font-family:'Syne',sans-serif; font-size:.95rem; font-weight:700; margin-bottom:16px; }
.modal-acts  { display:flex; gap:7px; justify-content:flex-end; margin-top:20px; }

::-webkit-scrollbar       { width:4px; height:4px; }
::-webkit-scrollbar-track { background:transparent; }
::-webkit-scrollbar-thumb { background:var(--border-hi); border-radius:4px; }
</style>
</head>
<body>
<div class="toast-wrap" id="toastWrap"></div>

<div id="floatBar">
    <select class="fb-font-sel" id="fbFont" onchange="applyFormat('font',this.value)">
        <option value="DM Sans">DM Sans</option>
        <option value="Syne">Syne</option>
        <option value="Playfair Display">Playfair Display</option>
        <option value="Space Mono">Space Mono</option>
        <option value="Nunito">Nunito</option>
        <option value="Raleway">Raleway</option>
        <option value="Georgia">Georgia</option>
        <option value="Arial">Arial</option>
    </select>
    <div class="fb-sep"></div>
    <button class="fb-btn" onclick="stepSize(-2)"><i class="bi bi-dash"></i></button>
    <input class="fb-size" id="fbSize" type="number" value="32" min="8" max="120"
           onchange="applyFormat('size',this.value)"
           onkeydown="if(event.key==='Enter')applyFormat('size',this.value)">
    <button class="fb-btn" onclick="stepSize(2)"><i class="bi bi-plus"></i></button>
    <div class="fb-sep"></div>
    <button class="fb-btn" id="fbBold"      onclick="toggleFmt('bold')"      ><i class="bi bi-type-bold"></i></button>
    <button class="fb-btn" id="fbItalic"    onclick="toggleFmt('italic')"    ><i class="bi bi-type-italic"></i></button>
    <button class="fb-btn" id="fbUnderline" onclick="toggleFmt('underline')" ><i class="bi bi-type-underline"></i></button>
    <div class="fb-sep"></div>
    <div class="align-group">
        <button class="fb-btn" id="fbAlLeft"   onclick="applyFormat('align','left')"  ><i class="bi bi-text-left"></i></button>
        <button class="fb-btn" id="fbAlCenter" onclick="applyFormat('align','center')"><i class="bi bi-text-center"></i></button>
        <button class="fb-btn" id="fbAlRight"  onclick="applyFormat('align','right')" ><i class="bi bi-text-right"></i></button>
    </div>
    <div class="fb-sep"></div>
    <input type="color" class="fb-color" id="fbColor" value="#1a1a2e" oninput="applyFormat('color',this.value)">
    <div class="fb-sep"></div>
    <button class="fb-btn" onclick="deleteSelected()" style="color:var(--red)"><i class="bi bi-trash3"></i></button>
</div>

<!-- Modal: Nueva diapositiva -->
<div class="modal-ov" id="mNueva">
    <div class="modal-box">
        <p class="modal-title"><i class="bi bi-plus-square me-2" style="color:var(--accent)"></i>Nueva diapositiva</p>
        <div class="fb-blk">
            <div class="fl">Título</div>
            <input type="text" id="mNT" class="fi" placeholder="Título de la diapositiva">
        </div>
        <div class="fb-blk">
            <div class="fl">Contenido</div>
            <textarea id="mNC" class="fi" rows="3" placeholder="Escribe algo..."></textarea>
        </div>
        <div class="modal-acts">
            <button class="btn btn-ghost"  onclick="closeModal('mNueva')">Cancelar</button>
            <button class="btn btn-accent" onclick="crearSlide()"><i class="bi bi-plus"></i> Crear</button>
        </div>
    </div>
</div>

<!-- Modal: Eliminar -->
<div class="modal-ov" id="mElim">
    <div class="modal-box">
        <p class="modal-title"><i class="bi bi-exclamation-triangle me-2" style="color:var(--red)"></i>Eliminar diapositiva</p>
        <p style="color:var(--text-mid);font-size:.83rem;">Esta acción es irreversible. La diapositiva se eliminará de todos los cursos donde esté asignada. ¿Continuar?</p>
        <input type="hidden" id="delId">
        <div class="modal-acts">
            <button class="btn btn-ghost" onclick="closeModal('mElim')">Cancelar</button>
            <button class="btn btn-red"   onclick="doDelete()"><i class="bi bi-trash3"></i> Eliminar</button>
        </div>
    </div>
</div>

<div class="app">
    <header class="nav">
        <div style="display:flex;align-items:center;gap:12px;flex:1;min-width:0">
            <a href="panel.php" class="brand">
                <i class="bi bi-collection-play-fill" style="color:var(--accent)"></i>
                Biblioteca de <em>Diapositivas</em>
            </a>
            <?php if ($curso_id && $curso_nombre): ?>
            <div class="curso-ctx">
                <i class="bi bi-funnel-fill" style="color:var(--amber);font-size:.7rem"></i>
                Filtrando: <strong><?= htmlspecialchars($curso_nombre) ?></strong>
                <a href="diapositivas.php" title="Ver toda la biblioteca">
                    <i class="bi bi-x-circle" style="font-size:.8rem"></i>
                </a>
            </div>
            <?php endif; ?>
        </div>
        <div style="display:flex;align-items:center;gap:7px">
            <div id="saveSt" class="save-st"></div>
            <?php if ($slide_actual): ?>
            <button class="btn btn-ghost" onclick="presentar()"><i class="bi bi-fullscreen"></i> Presentar</button>
            <button class="btn btn-accent" onclick="guardar()"><i class="bi bi-floppy2"></i> Guardar <small style="opacity:.7;font-size:.65rem">Ctrl+S</small></button>
            <?php endif; ?>
            <a href="panel.php" class="btn btn-ghost"><i class="bi bi-arrow-left"></i> Panel</a>
        </div>
    </header>

    <div class="ws">
        <!-- Toolbar -->
        <aside class="ltb">
            <button class="tb-btn active" data-tip="Seleccionar" id="tbSel"  onclick="setTool('sel')"><i class="bi bi-cursor"></i></button>
            <div class="tb-sep"></div>
            <button class="tb-btn" data-tip="Añadir Texto"  id="tbText" onclick="setTool('text')"><i class="bi bi-type"></i></button>
            <button class="tb-btn" data-tip="Añadir Imagen" id="tbImg"  onclick="setTool('img')"><i class="bi bi-image"></i></button>
            <button class="tb-btn" data-tip="Rectángulo"    id="tbRect" onclick="setTool('rect')"><i class="bi bi-square"></i></button>
            <button class="tb-btn" data-tip="Círculo"       id="tbCirc" onclick="setTool('circ')"><i class="bi bi-circle"></i></button>
            <button class="tb-btn" data-tip="Línea"         id="tbLine" onclick="setTool('line')"><i class="bi bi-dash-lg"></i></button>
            <div class="tb-sep"></div>
            <button class="tb-btn" data-tip="Deshacer (Ctrl+Z)" onclick="undoLast()"><i class="bi bi-arrow-counterclockwise"></i></button>
            <div style="margin-top:auto"></div>
            <button class="tb-btn" data-tip="Ajustar zoom" onclick="ajustarZoom()"><i class="bi bi-aspect-ratio"></i></button>
        </aside>

        <!-- Canvas -->
        <section class="canvas-area" id="canvasArea" onclick="deselectAll(event)">
            <?php if (!$slide_actual): ?>
                <div class="empty-state">
                    <i class="bi bi-easel"></i>
                    <p>La biblioteca está vacía.<br>
                    <a href="#" onclick="openModal('mNueva');return false">Crea la primera diapositiva</a></p>
                </div>
            <?php else: ?>
            <div id="slideWrap" style="position:relative;transform-origin:center center;">
                <div class="slide-frame" id="mainCanvas"
                     style="background:<?= htmlspecialchars($slide_actual['color_fondo']??'#ffffff') ?>;"
                     ondblclick="onCanvasDblClick(event)">

                    <div class="el" id="elTitle" data-eid="title"
                         style="left:<?= $pos['title']['x'] ?>px;top:<?= $pos['title']['y'] ?>px;
                                width:<?= $pos['title']['w'] ?>px;<?= $pos['title']['h']!='auto'?'height:'.$pos['title']['h'].'px;':'' ?>">
                        <div id="viewT" contenteditable="false"
                             style="font-family:'<?= htmlspecialchars($est['title']['fontFamily']) ?>',sans-serif;
                                    font-size:<?= $est['title']['fontSize'] ?>px;
                                    font-weight:<?= $est['title']['bold']?'700':'400' ?>;
                                    font-style:<?= $est['title']['italic']?'italic':'normal' ?>;
                                    text-decoration:<?= $est['title']['underline']?'underline':'none' ?>;
                                    text-align:<?= $est['title']['align'] ?>;
                                    color:<?= htmlspecialchars($slide_actual['color_texto']??'#1a1a2e') ?>;
                                    line-height:1.2;outline:none;word-break:break-word;">
                            <?= htmlspecialchars($slide_actual['titulo']??'Título de la diapositiva') ?>
                        </div>
                    </div>

                    <div class="el" id="elBody" data-eid="body"
                         style="left:<?= $pos['body']['x'] ?>px;top:<?= $pos['body']['y'] ?>px;
                                width:<?= $pos['body']['w'] ?>px;<?= $pos['body']['h']!='auto'?'height:'.$pos['body']['h'].'px;':'' ?>">
                        <div id="viewC" contenteditable="false"
                             style="font-family:'<?= htmlspecialchars($est['body']['fontFamily']) ?>',sans-serif;
                                    font-size:<?= $est['body']['fontSize'] ?>px;
                                    font-weight:<?= $est['body']['bold']?'700':'400' ?>;
                                    font-style:<?= $est['body']['italic']?'italic':'normal' ?>;
                                    text-decoration:<?= $est['body']['underline']?'underline':'none' ?>;
                                    text-align:<?= $est['body']['align'] ?>;
                                    color:<?= htmlspecialchars($slide_actual['color_texto']??'#444') ?>;
                                    opacity:.85;line-height:1.6;outline:none;word-break:break-word;">
                            <?= htmlspecialchars($slide_actual['contenido']??'Haz clic para editar el contenido.') ?>
                        </div>
                    </div>

                    <div class="el" id="elImg" data-eid="img"
                         style="left:<?= $pos['img']['x'] ?>px;top:<?= $pos['img']['y'] ?>px;
                                width:<?= $pos['img']['w'] ?>px;height:<?= $pos['img']['h'] ?>px;
                                display:<?= !empty($slide_actual['imagen'])?'block':'none' ?>;">
                        <img id="viewI"
                             src="<?= !empty($slide_actual['imagen'])?'../uploads/'.htmlspecialchars($slide_actual['imagen']):'' ?>"
                             style="width:100%;height:100%;object-fit:cover;border-radius:7px;box-shadow:0 8px 24px rgba(0,0,0,.22);pointer-events:none;">
                    </div>

                    <div class="el" id="elVideo" data-eid="video"
                         style="left:<?= $pos['img']['x'] ?>px;top:<?= $pos['img']['y'] ?>px;
                                width:<?= $pos['img']['w'] ?>px;height:<?= $pos['img']['h'] ?>px;
                                display:<?= !empty($slide_actual['video'])?'block':'none' ?>;">
                        <video id="viewV" controls style="width:100%;height:100%;object-fit:cover;border-radius:7px;box-shadow:0 8px 24px rgba(0,0,0,.22);">
                            <?php if (!empty($slide_actual['video'])): ?>
                                <source src="../uploads/<?= htmlspecialchars($slide_actual['video']) ?>" type="video/<?= pathinfo($slide_actual['video'], PATHINFO_EXTENSION) ?>">
                            <?php endif; ?>
                            Tu navegador no soporta video.
                        </video>
                    </div>
                </div>
            </div>

            <div class="nav-row">
                <button class="nav-c" id="btnPrev" onclick="navegar('ant')"><i class="bi bi-chevron-left"></i></button>
                <span class="page-ind" id="pageInd">01 / 01</span>
                <button class="nav-c" id="btnNext" onclick="navegar('sig')"><i class="bi bi-chevron-right"></i></button>
            </div>
            <?php endif; ?>
        </section>

        <!-- Right panel -->
        <aside class="rpanel">
            <div class="rp-head">
                <span class="rp-title">Propiedades</span>
                <?php if ($slide_actual): ?>
                <button class="btn btn-red" onclick="askDelete(<?= $slide_actual['id_diapositiva'] ?>)" style="padding:3px 8px;font-size:.7rem">
                    <i class="bi bi-trash3"></i>
                </button>
                <?php endif; ?>
            </div>
            <div class="rp-tabs">
                <div class="rp-tab on" onclick="switchTab('design',this)">Diseño</div>
                <div class="rp-tab"    onclick="switchTab('slides',this)">Biblioteca</div>
                <?php if ($slide_actual): ?>
                <div class="rp-tab"    onclick="switchTab('cursos',this)">Cursos</div>
                <?php endif; ?>
            </div>

            <!-- Tab Diseño -->
            <div id="tabDesign" class="rp-body">
                <?php if ($slide_actual): ?>
                <form id="editorForm" enctype="multipart/form-data">
                    <input type="hidden" name="id_diapositiva" id="fSlideId" value="<?= $slide_actual['id_diapositiva'] ?>">
                    <input type="hidden" name="curso_id" id="fCursoId" value="<?= $curso_id ?: '' ?>">
                    <input type="hidden" name="posiciones"     id="fPosiciones" value="">
                    <input type="hidden" name="estilos"        id="fEstilos"    value="">
                    <input type="hidden" name="html"           id="html_slide">
                    <div class="fb-blk">
                        <div class="fl">Título</div>
                        <input type="text" name="titulo" id="inT" class="fi"
                               value="<?= htmlspecialchars($slide_actual['titulo']??'') ?>"
                               oninput="syncText('viewT',this.value)">
                    </div>
                    <div class="fb-blk">
                        <div class="fl">Contenido</div>
                        <textarea name="contenido" id="inC" class="fi" rows="4"
                                  oninput="syncText('viewC',this.value)"><?= htmlspecialchars($slide_actual['contenido']??'') ?></textarea>
                    </div>
                    <div class="fb-blk">
                        <div class="fl">Colores</div>
                        <div class="color-row">
                            <div class="color-item">
                                <div style="font-size:.65rem;color:var(--text-lo);margin-bottom:3px">Fondo</div>
                                <input type="color" name="color_fondo" id="inBg" class="cswatch"
                                       value="<?= $slide_actual['color_fondo']??'#ffffff' ?>"
                                       oninput="document.getElementById('mainCanvas').style.background=this.value">
                            </div>
                            <div class="color-item">
                                <div style="font-size:.65rem;color:var(--text-lo);margin-bottom:3px">Texto base</div>
                                <input type="color" name="color_texto" id="inTxt" class="cswatch"
                                       value="<?= $slide_actual['color_texto']??'#1a1a2e' ?>"
                                       oninput="applyBaseColor(this.value)">
                            </div>
                        </div>
                    </div>
                    <div class="fb-blk">
                        <div class="fl">Imagen de apoyo</div>
                        <div class="fzone">
                            <input type="file" name="imagen" id="inI" accept="image/*" onchange="previewImg(this)">
                            <i class="bi bi-cloud-upload" style="font-size:1.3rem;color:var(--text-lo)"></i>
                            <p id="fzLabelImg">Clic o arrastra una imagen</p>
                        </div>
                        <?php if (!empty($slide_actual['imagen'])): ?>
                        <div style="margin-top:7px;display:flex;align-items:center;gap:7px">
                            <img src="../uploads/<?= htmlspecialchars($slide_actual['imagen']) ?>"
                                 style="width:36px;height:36px;object-fit:cover;border-radius:5px;border:1px solid var(--border-hi)">
                            <span style="font-size:.72rem;color:var(--text-mid);flex:1;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">
                                <?= htmlspecialchars($slide_actual['imagen']) ?>
                            </span>
                        </div>
                        <?php endif; ?>
                    </div>

                    <div class="fb-blk">
                        <div class="fl">Video de apoyo</div>
                        <div class="fzone">
                            <input type="file" name="video" id="inV" accept="video/mp4,video/webm,video/ogg" onchange="previewVideo(this)">
                            <i class="bi bi-cloud-upload" style="font-size:1.3rem;color:var(--text-lo)"></i>
                            <p id="fzLabelVid">Clic para seleccionar un video</p>
                        </div>
                        <?php if (!empty($slide_actual['video'])): ?>
                        <div style="margin-top:7px;display:flex;align-items:center;gap:7px">
                            <i class="bi bi-file-earmark-play" style="font-size:1.2rem;color:var(--text-mid)"></i>
                            <span style="font-size:.72rem;color:var(--text-mid);flex:1;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">
                                <?= htmlspecialchars($slide_actual['video']) ?>
                            </span>
                        </div>
                    <?php endif; ?>
                    </div>

                    <div class="fb-blk">
                        <div class="fl">Enlace (URL)</div>
                        <input type="url" name="link_url" class="fi" placeholder="https://example.com"
                               value="<?= htmlspecialchars($slide_actual['link_url'] ?? '') ?>">
                    </div>
                    <button type="button" class="btn btn-accent" onclick="guardar()" style="width:100%;justify-content:center">
                        <i class="bi bi-floppy2"></i> Guardar cambios
                    </button>
                </form>
                <?php else: ?>
                <div style="text-align:center;padding:30px 0;color:var(--text-lo)">
                    <i class="bi bi-easel" style="font-size:1.8rem;display:block;margin-bottom:8px"></i>
                    <p style="font-size:.78rem">Crea una diapositiva para empezar</p>
                </div>
                <?php endif; ?>
            </div>

            <!-- Tab Biblioteca (todas las slides) -->
            <div id="tabSlides" class="slides-tab" style="display:none">
                <div id="sortable">
                    <?php foreach ($slides_lista as $i => $s): ?>
                    <div class="sl-item <?= $s['id_diapositiva']==$slide_id?'on':'' ?>"
                         onclick="irA(<?= $s['id_diapositiva'] ?>)"
                         data-id="<?= $s['id_diapositiva'] ?>">
                        <span class="sl-num"><?= str_pad($i+1,2,'0',STR_PAD_LEFT) ?></span>
                        <span class="sl-name"><?= htmlspecialchars($s['titulo']?:'Sin título') ?></span>
                        <i class="bi bi-grip-vertical sl-grip" onclick="event.stopPropagation()"></i>
                        <span class="sl-del" onclick="event.stopPropagation();askDelete(<?= $s['id_diapositiva'] ?>)">
                            <i class="bi bi-x-lg"></i>
                        </span>
                    </div>
                    <?php endforeach; ?>
                </div>
                <button class="add-sl" onclick="openModal('mNueva')">
                    <i class="bi bi-plus-circle"></i> Nueva diapositiva
                </button>
            </div>

            <!-- Tab Cursos (asignación) -->
            <?php if ($slide_actual): ?>
            <div id="tabCursos" class="rp-body" style="display:none">
                <div class="fl" style="margin-bottom:10px">Asignada a estos cursos</div>
                <?php
                /* Cursos a los que pertenece esta slide */
                $asignados = [];
                $sa = $conn->prepare("SELECT curso_id FROM curso_diapositivas WHERE diapositiva_id=?");
                $sa->bind_param("i", $slide_actual['id_diapositiva']);
                $sa->execute();
                $ra = $sa->get_result();
                while($row = $ra->fetch_assoc()) $asignados[] = $row['curso_id'];
                $sa->close();

                /* Todos los cursos */
                $todos_cursos = $conn->query("SELECT id_curso, titulo FROM cursos ORDER BY titulo ASC");
                ?>
                <form id="formAsignar">
                    <input type="hidden" name="diapositiva_id" value="<?= $slide_actual['id_diapositiva'] ?>">
                    <div class="curso-assign-list" style="margin-bottom:12px">
                        <?php while($tc = $todos_cursos->fetch_assoc()): ?>
                        <div class="curso-assign-item">
                            <input type="checkbox" name="cursos[]" value="<?= $tc['id_curso'] ?>"
                                   id="ac<?= $tc['id_curso'] ?>"
                                   <?= in_array($tc['id_curso'], $asignados)?'checked':'' ?>>
                            <label for="ac<?= $tc['id_curso'] ?>" style="cursor:pointer;flex:1">
                                <?= htmlspecialchars($tc['titulo']) ?>
                            </label>
                        </div>
                        <?php endwhile; ?>
                    </div>
                    <button type="button" class="btn btn-accent" onclick="guardarAsignacion()" style="width:100%;justify-content:center">
                        <i class="bi bi-link-45deg"></i> Guardar asignación
                    </button>
                </form>
                <p style="font-size:.68rem;color:var(--text-lo);margin-top:10px;line-height:1.5">
                    También puedes asignar slides al <a href="cursos.php" style="color:var(--accent)">crear o editar un curso</a>.
                </p>
            </div>
            <?php endif; ?>
        </aside>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://code.jquery.com/ui/1.13.2/jquery-ui.min.js"></script>
<script>
const CANVAS_W   = 854;
const CANVAS_H   = 480;
const slidesData = <?= json_encode(array_values(array_column($slides_lista,'id_diapositiva'))) ?>;
let   currentId  = <?= $slide_id ?: ($slides_lista[0]['id_diapositiva'] ?? 0) ?>;
let   currTool   = 'sel';
let   selectedEl = null;
let   undoStack  = [];
let   dynCount   = 0;

const elStyles = {
    title: <?= json_encode($est['title']) ?>,
    body:  <?= json_encode($est['body'])  ?>,
};

function calcScale() {
    const area = document.getElementById('canvasArea');
    if (!area) return 1;
    return Math.min((area.clientWidth - 56) / CANVAS_W, (area.clientHeight - 80) / CANVAS_H, 1);
}
function getScale() {
    const wrap = document.getElementById('slideWrap');
    if (!wrap) return 1;
    const tr = window.getComputedStyle(wrap).transform;
    if (!tr || tr === 'none') return 1;
    const match = tr.match(/matrix\(([^,]+)/);
    return match ? parseFloat(match[1]) : 1;
}
function ajustarZoom() {
    const wrap = document.getElementById('slideWrap');
    if (!wrap) return;
    const s  = calcScale();
    const mh = ((CANVAS_H * s) - CANVAS_H) / 2;
    const mw = ((CANVAS_W * s) - CANVAS_W) / 2;
    wrap.style.transform    = `scale(${s})`;
    wrap.style.marginTop    = mh + 'px';
    wrap.style.marginBottom = mh + 'px';
    wrap.style.marginLeft   = mw + 'px';
    wrap.style.marginRight  = mw + 'px';
}
window.addEventListener('load',   ajustarZoom);
window.addEventListener('resize', ajustarZoom);

function toast(msg, type='info', ms=2800) {
    const icons = {ok:'bi-check-circle-fill',err:'bi-exclamation-circle-fill',info:'bi-info-circle-fill'};
    const el = document.createElement('div');
    el.className = `toast-msg ${type}`;
    el.innerHTML = `<i class="bi ${icons[type]||icons.info}"></i>${msg}`;
    document.getElementById('toastWrap').appendChild(el);
    setTimeout(() => { el.style.animation='tOut .25s ease forwards'; setTimeout(()=>el.remove(),260); }, ms);
}

function openModal(id)  { document.getElementById(id).classList.add('open'); }
function closeModal(id) { document.getElementById(id).classList.remove('open'); }
document.querySelectorAll('.modal-ov').forEach(m => m.addEventListener('click', e=>{ if(e.target===m) m.classList.remove('open'); }));

function switchTab(tab, el) {
    document.querySelectorAll('.rp-tab').forEach(t => t.classList.remove('on'));
    el.classList.add('on');
    document.getElementById('tabDesign').style.display = tab==='design' ? 'block' : 'none';
    const tabS = document.getElementById('tabSlides');
    const tabC = document.getElementById('tabCursos');
    if (tabS) tabS.style.display = tab==='slides' ? 'flex' : 'none';
    if (tabC) tabC.style.display = tab==='cursos' ? 'block' : 'none';
    if (tab==='slides') tabS.style.flexDirection = 'column';
}

function syncText(viewId, val) {
    const el = document.getElementById(viewId);
    if (el) el.textContent = val || (viewId==='viewT' ? 'Título' : 'Contenido');
}

function setTool(t) {
    currTool = t;
    document.querySelectorAll('.tb-btn').forEach(b => b.classList.remove('active'));
    const map = {sel:'tbSel',text:'tbText',img:'tbImg',rect:'tbRect',circ:'tbCirc',line:'tbLine'};
    if (map[t]) document.getElementById(map[t])?.classList.add('active');
    if (t==='img') { document.getElementById('inI')?.click(); toast('Selecciona imagen desde el panel','info'); setTool('sel'); }
}

function selectEl(el, e) {
    if (e) e.stopPropagation();
    deselectAll();
    selectedEl = el;
    el.classList.add('sel');
    document.getElementById('mainCanvas')?.classList.add('sel-frame');
    showFloatBar(el);
}
function deselectAll(e) {
    const fb = document.getElementById('floatBar');
    if (e && fb && fb.contains(e.target)) return;
    if (selectedEl) selectedEl.classList.remove('sel');
    selectedEl = null;
    document.getElementById('mainCanvas')?.classList.remove('sel-frame');
    hideFloatBar();
    document.querySelectorAll('.el [contenteditable]').forEach(ce => { ce.contentEditable='false'; ce.style.cursor='default'; });
}

function showFloatBar(el) {
    const fb = document.getElementById('floatBar');
    if (!fb) return;
    const r = el.getBoundingClientRect();
    const fbW = 580;
    let top  = r.top - 46;
    let left = r.left;
    if (left + fbW > window.innerWidth - 10) left = window.innerWidth - fbW - 10;
    if (left < 10) left = 10;
    if (top  < 8)  top  = r.bottom + 8;
    fb.style.top  = top + 'px';
    fb.style.left = left + 'px';
    fb.classList.add('show');
    loadFBValues(el);
}
function hideFloatBar() { document.getElementById('floatBar')?.classList.remove('show'); }

function loadFBValues(el) {
    const eid = el.dataset.eid;
    const st  = elStyles[eid] || {};
    const inner = el.querySelector('[contenteditable]') || el.querySelector('div');
    if (!inner) return;
    const cs = window.getComputedStyle(inner);
    const ff = (st.fontFamily || cs.fontFamily || 'DM Sans').replace(/['"]/g,'').split(',')[0].trim();
    document.getElementById('fbFont').value = ff;
    document.getElementById('fbSize').value = parseInt(st.fontSize || cs.fontSize) || 16;
    setBtnOn('fbBold',      !!(st.bold      || parseInt(cs.fontWeight) >= 700));
    setBtnOn('fbItalic',    !!(st.italic    || cs.fontStyle === 'italic'));
    setBtnOn('fbUnderline', !!(st.underline || cs.textDecoration.includes('underline')));
    const align = st.align || cs.textAlign || 'left';
    ['fbAlLeft','fbAlCenter','fbAlRight'].forEach(id => document.getElementById(id)?.classList.remove('on'));
    const aMap = {left:'fbAlLeft',center:'fbAlCenter',right:'fbAlRight'};
    if (aMap[align]) document.getElementById(aMap[align])?.classList.add('on');
    document.getElementById('fbColor').value = rgbToHex(inner.style.color || cs.color) || '#1a1a2e';
}
function setBtnOn(id, on) { document.getElementById(id)?.classList.toggle('on', !!on); }

function applyFormat(prop, val) {
    if (!selectedEl) return;
    const eid   = selectedEl.dataset.eid;
    const inner = selectedEl.querySelector('[contenteditable]') || selectedEl.querySelector('div,p');
    if (!inner) return;
    if (!elStyles[eid]) elStyles[eid] = {};
    switch(prop) {
        case 'font':      inner.style.fontFamily   = `'${val}',sans-serif`; elStyles[eid].fontFamily = val; break;
        case 'size':      inner.style.fontSize     = val+'px'; elStyles[eid].fontSize = String(val); break;
        case 'bold':    { const on=inner.style.fontWeight==='700'; inner.style.fontWeight=on?'400':'700'; elStyles[eid].bold=!on; setBtnOn('fbBold',!on); break; }
        case 'italic':  { const on=inner.style.fontStyle==='italic'; inner.style.fontStyle=on?'normal':'italic'; elStyles[eid].italic=!on; setBtnOn('fbItalic',!on); break; }
        case 'underline':{ const on=inner.style.textDecoration.includes('underline'); inner.style.textDecoration=on?'none':'underline'; elStyles[eid].underline=!on; setBtnOn('fbUnderline',!on); break; }
        case 'align':   { inner.style.textAlign=val; elStyles[eid].align=val; ['fbAlLeft','fbAlCenter','fbAlRight'].forEach(id=>document.getElementById(id)?.classList.remove('on')); const m={left:'fbAlLeft',center:'fbAlCenter',right:'fbAlRight'}; if(m[val]) document.getElementById(m[val])?.classList.add('on'); break; }
        case 'color':     inner.style.color = val; elStyles[eid].color = val; break;
    }
    showFloatBar(selectedEl);
}
function toggleFmt(prop) { applyFormat(prop, null); }
function stepSize(d) {
    const cur = parseInt(document.getElementById('fbSize').value) || 16;
    const nv  = Math.max(8, Math.min(120, cur + d));
    document.getElementById('fbSize').value = nv;
    applyFormat('size', nv);
}
function applyBaseColor(val) {
    const vT = document.getElementById('viewT'); if(vT) vT.style.color = val;
    const vC = document.getElementById('viewC'); if(vC) vC.style.color = val;
}

function enableEdit(el) {
    const inner = el.querySelector('[contenteditable]');
    if (!inner) return;
    inner.contentEditable = 'true';
    inner.style.cursor    = 'text';
    inner.focus();
    const range = document.createRange();
    range.selectNodeContents(inner);
    const sel = window.getSelection();
    sel.removeAllRanges(); sel.addRange(range);
    const eid = el.dataset.eid;
    inner.oninput = () => {
        if (eid==='title') document.getElementById('inT').value = inner.textContent;
        if (eid==='body')  document.getElementById('inC').value = inner.textContent;
    };
}

function onCanvasDblClick(e) {
    const el = e.target.closest('.el');
    if (el) { selectEl(el, e); enableEdit(el); }
    else if (currTool !== 'sel') { addElementAt(e); }
}

function initEl(el) {
    $(el).on('mousedown', function(e) { selectEl(el, e); });
    $(el).draggable({
        containment:'#mainCanvas', grid:[4,4],
        start: function(event,ui) { $(this).data({ox:parseFloat(this.style.left)||0,oy:parseFloat(this.style.top)||0,mx:event.pageX,my:event.pageY}); },
        drag:  function(event,ui) { const s=getScale(); const dx=(event.pageX-$(this).data('mx'))/s; const dy=(event.pageY-$(this).data('my'))/s; ui.position.left=$(this).data('ox')+dx; ui.position.top=$(this).data('oy')+dy; },
        stop:  function() { savePositions(); if(selectedEl===el) showFloatBar(el); }
    });
    $(el).resizable({
        handles:'all', containment:'#mainCanvas',
        resize: function(event,ui) { const s=getScale(); const dw=(ui.size.width-ui.originalSize.width)/s; const dh=(ui.size.height-ui.originalSize.height)/s; const dl=(ui.position.left-ui.originalPosition.left)/s; const dt=(ui.position.top-ui.originalPosition.top)/s; ui.size.width=ui.originalSize.width+dw; ui.size.height=ui.originalSize.height+dh; ui.position.left=ui.originalPosition.left+dl; ui.position.top=ui.originalPosition.top+dt; },
        stop:   function() { savePositions(); if(selectedEl===el) showFloatBar(el); }
    });
}
document.querySelectorAll('.el').forEach(initEl);

document.getElementById('mainCanvas')?.addEventListener('click', function(e) {
    if (e.target !== this) return;
    if (['text','rect','circ','line'].includes(currTool)) addElementAt(e);
});

function savePositions() {
    const pos = {};
    document.querySelectorAll('#mainCanvas .el').forEach(el => {
        const eid = el.dataset.eid; if (!eid) return;
        pos[eid] = { x:Math.round(parseFloat(el.style.left)||0), y:Math.round(parseFloat(el.style.top)||0), w:Math.round(parseFloat(el.style.width)||0)||'auto', h:el.style.height?Math.round(parseFloat(el.style.height)):'auto' };
    });
    document.getElementById('fPosiciones').value = JSON.stringify(pos);
}
function saveEstilos() { document.getElementById('fEstilos').value = JSON.stringify(elStyles); }

function addElementAt(e) {
    const canvas = document.getElementById('mainCanvas'); if (!canvas) return;
    const rect = canvas.getBoundingClientRect(); const s = getScale();
    addElement(currTool, Math.round((e.clientX-rect.left)/s-60), Math.round((e.clientY-rect.top)/s-20));
    setTool('sel');
}
function addElement(type, cx, cy) {
    const canvas = document.getElementById('mainCanvas'); if (!canvas) return;
    const eid = 'dyn_'+(++dynCount); const x=cx??80, y=cy??200;
    let el;
    if (type==='text') { el=mkEl(eid,x,y,200,'auto'); el.innerHTML=`<div contenteditable="false" style="font-family:'DM Sans',sans-serif;font-size:18px;color:#333;outline:none;word-break:break-word;min-width:60px;min-height:24px;">Nuevo texto</div>`; elStyles[eid]={fontFamily:'DM Sans',fontSize:'18',bold:false,italic:false,underline:false,align:'left'}; toast('Texto añadido — doble clic para editar','info'); }
    else if (type==='rect') { el=mkEl(eid,x,y,140,80); el.innerHTML=`<div style="width:100%;height:100%;background:rgba(108,99,255,.2);border:2px solid #6c63ff;border-radius:6px;pointer-events:none;"></div>`; }
    else if (type==='circ') { el=mkEl(eid,x,y,100,100); el.innerHTML=`<div style="width:100%;height:100%;background:rgba(255,101,132,.2);border:2px solid #ff6584;border-radius:50%;pointer-events:none;"></div>`; }
    else if (type==='line') { el=mkEl(eid,x,y,180,20); el.innerHTML=`<div style="width:100%;height:3px;background:#6c63ff;border-radius:2px;margin-top:8px;pointer-events:none;"></div>`; }
    if (el) { canvas.appendChild(el); initEl(el); undoStack.push({action:'add',id:eid}); selectEl(el); }
}
function mkEl(eid,x,y,w,h) {
    const d=document.createElement('div'); d.className='el'; d.dataset.eid=eid;
    d.style.left=x+'px'; d.style.top=y+'px'; d.style.width=w+'px';
    if (h!=='auto') d.style.height=h+'px'; return d;
}
function undoLast() {
    if (!undoStack.length) { toast('Nada que deshacer','info'); return; }
    const last = undoStack.pop();
    if (last.action==='add') { const el=document.querySelector(`[data-eid="${last.id}"]`); if(el){el.remove();hideFloatBar();toast('Elemento eliminado','info');} }
}
function deleteSelected() {
    if (!selectedEl) return;
    const eid = selectedEl.dataset.eid;
    if (['title','body','img'].includes(eid)) { selectedEl.style.display='none'; hideFloatBar(); selectedEl=null; toast('Elemento ocultado','info'); }
    else { selectedEl.remove(); hideFloatBar(); selectedEl=null; toast('Elemento eliminado','info'); }
}
function previewImg(input) {
    if (!input.files?.[0]) return;
    const lbl = document.getElementById('fzLabelImg');
    if (lbl) lbl.textContent = input.files[0].name;
    const reader = new FileReader();
    reader.onload = e => { const vi=document.getElementById('viewI'); const ei=document.getElementById('elImg'); const ev=document.getElementById('elVideo'); if(vi) vi.src=e.target.result; if(ei) ei.style.display='block'; if(ev) ev.style.display='none'; };
    reader.readAsDataURL(input.files[0]);
}

function previewVideo(input) {
    if (!input.files?.[0]) return;
    const lbl = document.getElementById('fzLabelVid');
    if (lbl) lbl.textContent = input.files[0].name;
    const fileURL = URL.createObjectURL(input.files[0]);
    const vv = document.getElementById('viewV');
    const ev = document.getElementById('elVideo');
    const ei = document.getElementById('elImg');
    if (vv) {
        vv.src = fileURL;
        vv.load();
    }
    if (ev) ev.style.display = 'block';
    if (ei) ei.style.display = 'none';
}

if (document.getElementById('sortable')) {
    $('#sortable').sortable({
        handle: '.sl-grip',
        update() {
            const orden = $('.sl-item').map(function(){ return $(this).data('id'); }).get();
            $.post('ordenar_diapositivas.php', {orden}, () => toast('Orden actualizado','ok'));
        }
    });
}

/* GUARDAR */
async function guardar() {
    savePositions(); saveEstilos();
    const vT = document.getElementById('viewT');
    const vC = document.getElementById('viewC');
    if (vT) document.getElementById('inT').value = vT.textContent.trim();
    if (vC) document.getElementById('inC').value = vC.textContent.trim();
    document.getElementById('html_slide').value = document.getElementById('mainCanvas').innerHTML;

    const fd = new FormData(document.getElementById('editorForm'));
    const st = document.getElementById('saveSt');
    st.className='save-st saving';
    st.innerHTML='<span class="spinner-border spinner-border-sm" style="width:11px;height:11px;border-width:2px;"></span> Guardando...';

    try {
        const res  = await fetch('guardar_diapositiva.php', {method:'POST',body:fd});
        const text = await res.text();
        let json;

        // Permitir respuestas que incluyan warnings al principio y JSON al final
        const clean = text.trim().replace(/^(.*?)(\{\s*"ok"[\s\S]*)$/, '$2');

        try {
            json = JSON.parse(clean);
        } catch (parseErr) {
            console.error('respuesta no JSON:', text);
            if (text.toLowerCase().includes('post content-length')) {
                throw new Error('Carga demasiado grande para post_max_size. Usa archivos menores o ajusta post_max_size en php.ini.');
            }
            throw new Error('Respuesta inválida del servidor. Ver consola para más detalles.');
        }

        if (!res.ok) throw new Error(`HTTP ${res.status}: ${json.msg||'error'}`);
        if (!json.ok) throw new Error(json.msg||'Error del servidor');

        st.className='save-st saved'; st.innerHTML='<i class="bi bi-check-all"></i> Guardado';
        setTimeout(()=>{ st.className='save-st'; }, 2400);
        toast('Cambios guardados','ok');
        const title = document.getElementById('inT').value || 'Sin título';
        $(`.sl-item[data-id="${currentId}"] .sl-name`).text(title);

    } catch(err) {
        console.error('guardar error', err);
        st.className='save-st err'; st.innerHTML='<i class="bi bi-exclamation-circle"></i> Error';
        setTimeout(()=>{ st.className='save-st'; }, 3000);
        toast('Error al guardar: '+err.message,'err');
    }
}

/* CREAR SLIDE */
async function crearSlide() {
    const titulo    = document.getElementById('mNT').value.trim();
    const contenido = document.getElementById('mNC').value.trim();
    if (!titulo) { toast('El título es obligatorio','err'); return; }
    const fd = new FormData();
    fd.append('titulo', titulo); fd.append('contenido', contenido); fd.append('accion', 'nueva');
    const cursoId = <?= $curso_id ?: '0' ?>;
    if (cursoId > 0) fd.append('curso_id', cursoId);
    /* Sin curso_id → diapositiva global */
    try {
        const res  = await fetch('guardar_diapositiva.php', {method:'POST',body:fd});
        const json = await res.json();
        if (json.ok && json.id) {
            closeModal('mNueva');
            document.getElementById('mNT').value = '';
            document.getElementById('mNC').value = '';
            toast('Diapositiva creada en la biblioteca','ok');
            setTimeout(() => irA(json.id), 400);
        } else throw new Error(json.msg||'Error');
    } catch(err) { toast('Error: '+err.message,'err'); }
}

/* GUARDAR ASIGNACIÓN */
async function guardarAsignacion() {
    const fd = new FormData(document.getElementById('formAsignar'));
    try {
        const res = await fetch('asignar_diapositiva.php', {method:'POST', body:fd});
        if (!res.ok) throw new Error(`HTTP ${res.status}: ${await res.text()}`);
        const text = await res.text();
        let json;
        try {
            json = JSON.parse(text);
        } catch(e) {
            throw new Error('Respuesta no es JSON válido: ' + text.substring(0,200));
        }
        if (json.ok) {
            const cnt = json.asignados ?? 0;
            toast(`Asignación guardada (${cnt} curso${cnt!==1?'s':''})`, 'ok');
        } else throw new Error(json.msg||'Error');
    } catch(err) { toast('Error: '+err.message,'err'); }
}

function askDelete(id) { document.getElementById('delId').value=id; openModal('mElim'); }
async function doDelete() {
    const id = document.getElementById('delId').value;
    closeModal('mElim');
    const fd = new FormData(); fd.append('id',id); fd.append('accion','eliminar');
    try {
        const res  = await fetch('guardar_diapositiva.php', {method:'POST',body:fd});
        const json = await res.json();
        if (json.ok) {
            toast('Eliminada','ok');
            const idx    = slidesData.indexOf(parseInt(id));
            const nextId = slidesData[idx-1] || slidesData[idx+1] || null;
            setTimeout(() => nextId ? irA(nextId) : (window.location.href='diapositivas.php'), 400);
        } else throw new Error(json.msg||'Error');
    } catch(err) { toast('Error: '+err.message,'err'); }
}

function navegar(dir) {
    const idx = slidesData.indexOf(currentId);
    if (dir==='sig' && idx < slidesData.length-1) irA(slidesData[idx+1]);
    if (dir==='ant' && idx > 0)                   irA(slidesData[idx-1]);
}
function irA(id) {
    const url = new URL(window.location.href);
    url.searchParams.set('slide', id);
    <?php if ($curso_id): ?>url.searchParams.set('curso', <?= $curso_id ?>);<?php endif; ?>
    window.location.href = url.toString();
}

function presentar() {
    const canvas = document.getElementById('mainCanvas'); if (!canvas) return;
    const bg = canvas.style.background || canvas.style.backgroundColor || '#ffffff';
    const displayMap = {};
    canvas.querySelectorAll('.el').forEach(el => { if(el.dataset.eid) displayMap[el.dataset.eid]=el.style.display||'block'; });
    const overlay = document.createElement('div');
    overlay.style.cssText='position:fixed;inset:0;background:#000;z-index:99999;cursor:none;overflow:hidden;';
    const clone = canvas.cloneNode(true);
    clone.style.cssText=`width:854px;height:480px;position:absolute;top:0;left:0;border-radius:0;box-shadow:none;pointer-events:none;background:${bg};transform-origin:top left;`;
    const scale = Math.min(window.innerWidth/854, window.innerHeight/480);
    const offsetX = (window.innerWidth-854*scale)/2;
    const offsetY = (window.innerHeight-480*scale)/2;
    clone.style.transform = `translate(${offsetX}px,${offsetY}px) scale(${scale})`;
    clone.querySelectorAll('.ui-resizable-handle').forEach(h=>h.remove());
    clone.querySelectorAll('.el,.sel').forEach(el => {
        const eid=el.dataset.eid; el.classList.remove('el','sel');
        el.style.border='none'; el.style.outline='none'; el.style.padding='4px 6px';
        el.querySelectorAll('[contenteditable]').forEach(ce=>ce.removeAttribute('contenteditable'));
        if (eid && displayMap[eid]!==undefined) el.style.display=displayMap[eid];
    });
    clone.querySelectorAll('img').forEach(img=>{ img.style.maxWidth='100%';img.style.maxHeight='100%';img.style.objectFit='contain';img.style.display='block'; });
    clone.classList.remove('sel-frame');
    overlay.appendChild(clone); document.body.appendChild(overlay);
    const cerrar = () => { overlay.remove(); document.removeEventListener('keydown', onKey); };
    const onKey  = e => { if(['Escape',' ','Enter'].includes(e.key)) cerrar(); };
    overlay.addEventListener('click', cerrar);
    document.addEventListener('keydown', onKey);
    toast('ESC o clic para salir','info',2000);
}

(function() {
    const total = slidesData.length;
    let idx = slidesData.indexOf(currentId)+1;
    if (idx<1) idx=1;
    const fmt = n => String(n).padStart(2,'0');
    const pi  = document.getElementById('pageInd');
    if (pi) pi.textContent = `${fmt(idx)} / ${fmt(total)}`;
    const bp = document.getElementById('btnPrev');
    const bn = document.getElementById('btnNext');
    if (bp) bp.disabled = (idx===1);
    if (bn) bn.disabled = (idx===total);
})();

document.addEventListener('keydown', function(e) {
    const tag = document.activeElement?.tagName?.toLowerCase();
    const isEditing = ['input','textarea','select'].includes(tag) || document.activeElement?.contentEditable==='true';
    if (e.ctrlKey||e.metaKey) {
        if (e.key==='s') { e.preventDefault(); guardar(); return; }
        if (e.key==='z') { e.preventDefault(); undoLast(); return; }
        if (selectedEl) {
            if (e.key==='b') { e.preventDefault(); toggleFmt('bold');      return; }
            if (e.key==='i') { e.preventDefault(); toggleFmt('italic');    return; }
            if (e.key==='u') { e.preventDefault(); toggleFmt('underline'); return; }
        }
    }
    if (!isEditing) {
        if (e.key==='ArrowRight') navegar('sig');
        if (e.key==='ArrowLeft')  navegar('ant');
        if (e.key==='Escape') { deselectAll(); document.querySelectorAll('.modal-ov.open').forEach(m=>m.classList.remove('open')); }
        if ((e.key==='Delete'||e.key==='Backspace') && selectedEl) { if(!['title','body','img'].includes(selectedEl.dataset.eid)) deleteSelected(); }
        if (e.key==='t') { e.preventDefault(); setTool('text'); addElement('text',120,220); }
        if (e.key==='r') { e.preventDefault(); setTool('rect'); addElement('rect',200,180); }
        if (e.key==='c') { e.preventDefault(); setTool('circ'); addElement('circ',300,180); }
    }
});

function rgbToHex(rgb) {
    if (!rgb||rgb.startsWith('#')) return rgb;
    const m=rgb.match(/\d+/g);
    if (!m||m.length<3) return '#000000';
    return '#'+m.slice(0,3).map(n=>parseInt(n).toString(16).padStart(2,'0')).join('');
}
</script>
</body>
</html>