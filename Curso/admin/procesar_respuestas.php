<?php
require_once "../conexion.php";

$curso_id = $_POST['curso_id'];

$preguntas=$conn->query("SELECT * FROM preguntas WHERE curso_id=$curso_id");

$total=0;
$correctas=0;

while($p=$preguntas->fetch_assoc()){

$total++;

$nombre="pregunta_".$p['id_pregunta'];

if(isset($_POST[$nombre])){

$respuesta=$_POST[$nombre];

$verificar=$conn->query("SELECT * FROM opciones 
WHERE id_opcion=$respuesta AND correcta=1");

if($verificar->num_rows>0){
$correctas++;
}

}

}

$nota=($correctas/$total)*100;

$estado = ($nota>=60) ? "Aprobado" : "Reprobado";
$color = ($nota>=60) ? "success" : "danger";

?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Resultado del Examen</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;700;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    
    <style>
        body { background: #fcfcfc; font-family: 'Inter', sans-serif; padding: 60px 0; }
        .card { border: 1px solid #e0e0e0; border-radius: 0; box-shadow: none !important; }
        .card-header { background: #000 !important; color: #fff; border-radius: 0 !important; padding: 15px; font-size: 0.8rem; text-transform: uppercase; letter-spacing: 1px; text-align: center; }
        .resultado { font-size: 5rem; font-weight: 900; line-height: 1; margin: 20px 0; color: #000; }
        .alert-custom { border-radius: 0; border: 1px solid #000; background: #fff; color: #000; font-weight: 700; text-transform: uppercase; letter-spacing: 1px; padding: 15px; margin-bottom: 25px; }
        .btn-primary { background: #000; border: none; border-radius: 0; padding: 12px; text-transform: uppercase; font-weight: 600; font-size: 0.8rem; }
        .btn-primary:hover { background: #333; }
        .stats { font-size: 0.9rem; color: #666; margin-bottom: 25px; }
    </style>
</head>

<body>

<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-5">
            <div class="card">
                <div class="card-header">Resultado del Examen</div>
                <div class="card-body text-center p-5">
                    
                    <h2 class="resultado">
                        <?php echo round($nota); ?><span style="font-size: 2rem;">%</span>
                    </h2>

                    <p class="stats">
                        Preguntas totales: <b><?php echo $total; ?></b> <br>
                        Respuestas correctas: <b><?php echo $correctas; ?></b>
                    </p>

                    <div class="alert alert-custom">
                        <?php echo $estado; ?>
                    </div>

                    <a href="resultados.php" class="btn btn-primary w-100">
                        Ver Resultados
                    </a>

                </div>
            </div>
        </div>
    </div>
</div>

</body>
</html>