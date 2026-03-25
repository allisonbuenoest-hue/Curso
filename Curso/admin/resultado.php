<?php

$curso=$_GET['curso'];
$correctas=$_GET['correctas'];
$total=$_GET['total'];
$puntaje=$_GET['puntaje'];

?>

<!DOCTYPE html>
<html>

<head>

<title>Resultado del Examen</title>

<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">

</head>

<body class="bg-light">

<div class="container mt-5">

<div class="card shadow text-center">

<div class="card-header bg-primary text-white">
Resultado del Examen
</div>

<div class="card-body">

<h4>Preguntas correctas</h4>

<h2><?php echo $correctas; ?> / <?php echo $total; ?></h2>

<br>

<h4>Puntaje obtenido</h4>

<h1><?php echo round($puntaje); ?>%</h1>

<br>

<?php

if($puntaje>=70){
echo "<div class='alert alert-success'>✔ Aprobado</div>";
}else{
echo "<div class='alert alert-danger'>✘ Reprobado</div>";
}

?>

<a href="cursos.php" class="btn btn-primary">
Volver a cursos
</a>

</div>

</div>

</div>

</body>
</html>