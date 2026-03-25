<?php
session_start();

// Verificar CSRF si viene del formulario
if(isset($_POST['cerrar_sesion'])){
    if(!empty($_SESSION['csrf_token']) && !empty($_POST['csrf_token'])){
        if(!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])){
            // Token inválido — igual cerramos por seguridad
        }
    }
}

session_unset();
session_destroy();

header("Location: login.php");
exit();
