<?php
require_once "../conexion.php";

$curso_id=$_POST['curso_id'];

$preguntas=$conn->query("SELECT * FROM preguntas WHERE curso_id=$curso_id");

$total=0;
$correctas=0;

while($p=$preguntas->fetch_assoc()){

$id=$p['id_pregunta'];

if(isset($_POST['pregunta_'.$id])){

$respuesta=$_POST['pregunta_'.$id];

$verificar=$conn->query("SELECT * FROM opciones 
WHERE id_opcion=$respuesta AND correcta=1");

if($verificar->num_rows>0){
$correctas++;
}

}

$total++;

}

$puntaje=0;

if($total>0){
$puntaje=($correctas/$total)*100;
}

header("Location: resultado.php?curso=$curso_id&correctas=$correctas&total=$total&puntaje=$puntaje");
?>