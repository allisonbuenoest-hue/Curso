<?php
require_once "../conexion.php";

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: usuarios.php");
    exit();
}

$id_usuario = intval($_GET['id']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = trim($_POST['nombre'] ?? '');
    $correo = trim($_POST['correo'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if ($nombre === '' || $correo === '') {
        $error = 'Nombre y correo son obligatorios.';
    } else {
        $stmt = $conn->prepare("UPDATE usuarios SET nombre = ?, correo = ?, password = ? WHERE id_usuario = ?");
        if (!$stmt) {
            $error = 'Error en la consulta: ' . $conn->error;
        } else {
            $stmt->bind_param('sssi', $nombre, $correo, $password, $id_usuario);
            if ($stmt->execute()) {
                $stmt->close();
                header("Location: usuarios.php");
                exit();
            } else {
                $error = 'Error al actualizar usuario: ' . $stmt->error;
                $stmt->close();
            }
        }
    }
}

$stmt = $conn->prepare("SELECT id_usuario, nombre, correo, password FROM usuarios WHERE id_usuario = ? AND rol = 'estudiante'");
$stmt->bind_param('i', $id_usuario);
$stmt->execute();
$result = $stmt->get_result();
$usuario = $result->fetch_assoc();
$stmt->close();

if (!$usuario) {
    header("Location: usuarios.php");
    exit();
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Editar Estudiante</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
</head>
<body class="bg-light">
<div class="container mt-5">
    <a href="usuarios.php" class="btn btn-outline-secondary mb-3">← Volver a Usuarios</a>
    <h3>Editar Estudiante</h3>
    <?php if (!empty($error)): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    <form method="POST">
        <div class="mb-3">
            <label>Nombre</label>
            <input type="text" name="nombre" class="form-control" required value="<?= htmlspecialchars($usuario['nombre']) ?>">
        </div>
        <div class="mb-3">
            <label>Correo</label>
            <input type="email" name="correo" class="form-control" required value="<?= htmlspecialchars($usuario['correo']) ?>">
        </div>
        <div class="mb-3">
            <label>Contraseña</label>
            <input type="text" name="password" class="form-control" value="<?= htmlspecialchars($usuario['password']) ?>">
            <small class="text-muted">Dejar igual para conservar la contraseña actual.</small>
        </div>
        <button class="btn btn-primary">Guardar cambios</button>
    </form>
</div>
</body>
</html>
