<?php
require_once "../conexion.php";
if(!isset($_GET['id'])) die("Curso no especificado");
$curso_id = intval($_GET['id']);
$curso = $conn->query("SELECT * FROM cursos WHERE id_curso=$curso_id");
$c = $curso->fetch_assoc();
$preguntas = $conn->query("SELECT * FROM preguntas WHERE curso_id=$curso_id");
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Examen | RiAlto</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <style>
        body { background: #fcfcfc; font-family: 'Inter', sans-serif; padding: 40px 0; color: #333; }
        .exam-container { max-width: 700px; margin: auto; }
        .card { border: 1px solid #e0e0e0; border-radius: 0; box-shadow: none; margin-bottom: 25px; }
        .card-body { padding: 30px; }
        h3 { font-weight: 700; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 2rem; }
        .question-text { font-size: 1.1rem; font-weight: 600; margin-bottom: 20px; }
        .form-check { margin-bottom: 12px; }
        .form-check-input { border-radius: 0; border: 1px solid #ccc; cursor: pointer; }
        .form-check-input:checked { background-color: #000; border-color: #000; }
        .btn-submit { background: #000; color: #fff; border-radius: 0; padding: 15px; font-weight: 700; text-transform: uppercase; letter-spacing: 1px; border: none; }
        .btn-submit:hover { background: #333; color: #fff; }
    </style>
</head>
<body>

<div class="container exam-container">
    <h3><?php echo htmlspecialchars($c['titulo']); ?></h3>

    <form action="procesar_respuestas.php" method="POST">
        <?php
        if($preguntas->num_rows == 0):
            echo "<div class='alert alert-secondary' style='border-radius:0;'>No hay preguntas disponibles.</div>";
        else:
            $n = 1;
            while($p = $preguntas->fetch_assoc()):
        ?>
        <div class="card">
            <div class="card-body">
                <div style="font-size: 0.7rem; color: #888; font-weight: 700; margin-bottom: 10px;">PREGUNTA <?php echo $n++; ?></div>
                <p class="question-text"><?php echo htmlspecialchars($p['pregunta']); ?></p>

                <?php
                $opciones = $conn->query("SELECT * FROM opciones WHERE pregunta_id=".$p['id_pregunta']);
                while($o = $opciones->fetch_assoc()):
                ?>
                <div class="form-check">
                    <input class="form-check-input" type="radio" name="pregunta_<?php echo $p['id_pregunta']; ?>" 
                           value="<?php echo $o['id_opcion']; ?>" id="opc<?php echo $o['id_opcion']; ?>" required>
                    <label class="form-check-label" for="opc<?php echo $o['id_opcion']; ?>">
                        <?php echo htmlspecialchars($o['opcion']); ?>
                    </label>
                </div>
                <?php endwhile; ?>
            </div>
        </div>
        <?php 
            endwhile;
        endif; 
        ?>

        <input type="hidden" name="curso_id" value="<?php echo $curso_id; ?>">
        <button type="submit" class="btn btn-submit w-100">Enviar Examen</button>
    </form>
</div>

</body>
</html>