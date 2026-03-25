<?php
ini_set('display_errors', 0);
ob_start();
require_once "../conexion.php";
ob_clean();
header('Content-Type: application/json; charset=utf-8');

$orden = $_POST['orden'] ?? [];
if (!is_array($orden) || !isset($conn)) {
    echo json_encode(['ok' => false]);
    exit;
}

$stmt = $conn->prepare("UPDATE diapositivas SET orden=? WHERE id_diapositiva=?");
foreach ($orden as $pos => $id) {
    $o = $pos + 1; $i = intval($id);
    $stmt->bind_param('ii', $o, $i);
    $stmt->execute();
}
$stmt->close();
echo json_encode(['ok' => true]);