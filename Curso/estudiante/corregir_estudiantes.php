<?php
session_start();
require_once "../conexion.php";

$curso_id = isset($_POST['curso_id']) ? intval($_POST['curso_id']) : 0;
$usuario_id = isset($_SESSION['id_usuario']) ? intval($_SESSION['id_usuario']) : 0;

if (!$curso_id || !$usuario_id) {
    header('Location: ver_cursos.php');
    exit();
}

$stmt = $conn->prepare("SELECT id_pregunta FROM preguntas WHERE curso_id = ?");
$stmt->bind_param('i', $curso_id);
$stmt->execute();
$preguntas = $stmt->get_result();
$stmt->close();

$total = 0;
$correctas = 0;

while ($p = $preguntas->fetch_assoc()) {

    $pregunta_id = $p['id_pregunta'];

    if(isset($_POST['respuesta'][$pregunta_id])){

        $respuesta = $_POST['respuesta'][$pregunta_id];

        $op = $conn->query("SELECT correcta FROM opciones WHERE id_opcion=$respuesta");
        $o = $op->fetch_assoc();

        if($o['correcta']==1){
            $correctas++;
        }

    }

    $total++;
}

$puntaje = $total === 0 ? 0 : ($correctas / $total) * 100;

/* guardar resultado */
$stmt3 = $conn->prepare("INSERT INTO resultados(usuario_id,curso_id,puntaje,fecha) VALUES (?, ?, ?, NOW())");
$stmt3->bind_param('iid', $usuario_id, $curso_id, $puntaje);
$stmt3->execute();
$stmt3->close();
?>

<!DOCTYPE html>
<html>

<head>

<title>Resultado del Examen</title>

<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">

</head>

<body class="bg-light">

<div class="container mt-5 text-center">

<h2>Resultado</h2>

<h4 class="mt-3">
Correctas: <?php echo $correctas; ?> / <?php echo $total; ?>
</h4>

<h3 class="mt-3">

<?php

echo round($puntaje)."%";

?>

</h3>

<?php

if($puntaje>=70){

echo "<div class='alert alert-success mt-3'>Aprobado</div>";

}else{

echo "<div class='alert alert-danger mt-3'>Reprobado</div>";

}

?>

<a href="mis_cursos.php" class="btn btn-primary mt-3">
Volver
</a>

</div>

</body>
</html>
