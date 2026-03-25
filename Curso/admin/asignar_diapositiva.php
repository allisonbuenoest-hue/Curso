<?php

require_once "../conexion.php";
header('Content-Type: application/json; charset=utf-8');

$diap_id = intval($_POST['diapositiva_id'] ?? 0);
$cursos  = isset($_POST['cursos']) && is_array($_POST['cursos']) ? array_map('intval', $_POST['cursos']) : [];
$cursos  = array_values(array_unique(array_filter($cursos, fn($x)=>$x>0)));

if (!$diap_id) {
    echo json_encode(['ok'=>false,'msg'=>'ID de diapositiva inválido']);
    exit;
}

// Verificar que existe diapositiva
$stmt0 = $conn->prepare("SELECT id_diapositiva FROM diapositivas WHERE id_diapositiva=?");
if (!$stmt0) {
    echo json_encode(['ok'=>false,'msg'=>'Error preparando consulta de verificación']);
    exit;
}
$stmt0->bind_param('i', $diap_id);
$stmt0->execute();
$res0 = $stmt0->get_result();
if (!$res0 || $res0->num_rows === 0) {
    $stmt0->close();
    echo json_encode(['ok'=>false,'msg'=>'Diapositiva no encontrada']);
    exit;
}
$stmt0->close();

// Eliminar asignaciones actuales
$del = $conn->prepare("DELETE FROM curso_diapositivas WHERE diapositiva_id=?");
if (!$del) {
    echo json_encode(['ok'=>false,'msg'=>'Error preparando consulta de eliminación']);
    exit;
}
$del->bind_param("i", $diap_id);
$del->execute();
$del->close();

// Guardar nuevas asignaciones
if (!empty($cursos)) {
    $ins = $conn->prepare("INSERT IGNORE INTO curso_diapositivas (curso_id, diapositiva_id, orden) VALUES (?,?,?)");
    if (!$ins) {
        echo json_encode(['ok'=>false,'msg'=>'Error preparando consulta de inserción']);
        exit;
    }
    foreach ($cursos as $idx => $cid) {
        $ins->bind_param("iii", $cid, $diap_id, $idx + 1);
        $ins->execute();
    }
    $ins->close();
}

// Mantener curso_id en tabla diapositivas para compatibilidad
$curso_default = count($cursos) === 1 ? $cursos[0] : null;
$stmt1 = $conn->prepare("UPDATE diapositivas SET curso_id = ? WHERE id_diapositiva = ?");
if (!$stmt1) {
    echo json_encode(['ok'=>false,'msg'=>'Error preparando consulta de actualización']);
    exit;
}
if ($curso_default === null) {
    $null = null;
    $stmt1->bind_param('ii', $null, $diap_id);
} else {
    $stmt1->bind_param('ii', $curso_default, $diap_id);
}
$stmt1->execute();
$stmt1->close();

echo json_encode(['ok'=>true,'asignados'=>count($cursos)]);