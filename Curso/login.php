<?php
session_start();
require_once "conexion.php";

$error_msg = ""; // Variable para capturar el mensaje de error

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (empty($_POST['correo']) || empty($_POST['password'])) {
        $error_msg = "Por favor, completa todos los campos.";
    } else {
        $correo = trim($_POST['correo']);
        $password = $_POST['password'];

        $sql = "SELECT id_usuario, nombre, password, rol FROM usuarios WHERE correo = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $correo);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $usuario = $result->fetch_assoc();

            if (password_verify($password, $usuario['password'])) {
                session_regenerate_id(true);

                $_SESSION['id_usuario'] = $usuario['id_usuario'];
                $_SESSION['nombre'] = $usuario['nombre'];
                $_SESSION['rol'] = $usuario['rol'];

                // Redirección basada en el rol
                if ($usuario['rol'] === "administrador") {
                    header("Location: admin/panel.php");
                } else {
                    header("Location: estudiante/index.php");
                }
                exit();
            } else {
                $error_msg = "Contraseña incorrecta.";
            }
        } else {
            $error_msg = "El correo electrónico no está registrado.";
        }
    }
}

// Soporte para el error vía URL por si vienes de otra página
if (isset($_GET['error']) && empty($error_msg)) {
    $error_msg = "Credenciales inválidas o sesión expirada.";
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistema de Autenticación | RiAlto</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
            background: #000;
            min-height: 100vh;
            display: flex;
            position: relative;
            overflow-x: hidden;
        }

        /* Animated Background */
        .background {
            position: absolute;
            inset: 0;
            z-index: 0;
        }

        .dot-pattern {
            position: absolute;
            inset: 0;
            opacity: 0.2;
            background-image: radial-gradient(circle at 1px 1px, #333 1px, transparent 0);
            background-size: 50px 50px;
        }

        .grid-pattern {
            position: absolute;
            inset: 0;
            background-image: 
                linear-gradient(rgba(255,255,255,.03) 1px, transparent 1px),
                linear-gradient(90deg, rgba(255,255,255,.03) 1px, transparent 1px);
            background-size: 100px 100px;
        }

        .blob {
            position: absolute;
            background: rgba(255,255,255,0.1);
            border-radius: 50%;
            filter: blur(80px);
            mix-blend-mode: overlay;
            animation: blob 7s infinite;
        }

        .blob1 { top: 0; left: -160px; width: 320px; height: 320px; }
        .blob2 { top: 0; right: -160px; width: 384px; height: 384px; animation-delay: 2s; }
        .blob3 { bottom: -128px; left: 160px; width: 384px; height: 384px; animation-delay: 4s; }

        @keyframes blob {
            0%, 100% { transform: translate(0, 0) scale(1); }
            33% { transform: translate(30px, -50px) scale(1.1); }
            66% { transform: translate(-20px, 20px) scale(0.9); }
        }

        /* Left Side - Hero */
        .hero-section {
            display: none;
            width: 50%;
            position: relative;
            z-index: 10;
            flex-direction: column;
            justify-content: space-between;
            padding: 64px;
            color: white;
        }

        @media (min-width: 1024px) {
            .hero-section { display: flex; }
        }

        .logo-box {
            width: 80px;
            height: 80px;
            background: white;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 48px;
            box-shadow: 0 25px 50px -12px rgba(0,0,0,0.5);
        }

        .logo-box svg {
            width: 48px;
            height: 48px;
            color: black;
        }

        .hero-title {
            font-size: 60px;
            font-weight: 300;
            margin-bottom: 24px;
            line-height: 1.1;
            letter-spacing: -1px;
        }

        .hero-title span {
            font-weight: 600;
        }

        .hero-subtitle {
            font-size: 18px;
            color: #999;
            max-width: 448px;
            line-height: 1.6;
            margin-bottom: 48px;
        }

        .copyright {
            font-size: 14px;
            color: #666;
        }

        /* Right Side - Login Form */
        .form-section {
            width: 100%;
            position: relative;
            z-index: 10;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 32px;
        }

        @media (min-width: 1024px) {
            .form-section { width: 50%; }
        }

        .form-container {
            width: 100%;
            max-width: 448px;
        }

        .mobile-logo {
            display: flex;
            justify-content: center;
            margin-bottom: 48px;
        }

        @media (min-width: 1024px) {
            .mobile-logo { display: none; }
        }

        .mobile-logo-box {
            width: 64px;
            height: 64px;
            background: white;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .mobile-logo-box svg {
            width: 40px;
            height: 40px;
            color: black;
        }

        .login-card {
            background: rgba(255,255,255,0.95);
            backdrop-filter: blur(20px);
            padding: 48px;
            box-shadow: 0 25px 50px -12px rgba(0,0,0,0.5);
            border: 1px solid rgba(255,255,255,0.2);
        }

        .card-header {
            margin-bottom: 40px;
        }

        .card-title {
            font-size: 30px;
            margin-bottom: 12px;
            letter-spacing: -0.5px;
        }

        .card-subtitle {
            color: #666;
            font-size: 14px;
        }

        .error-message {
            margin-bottom: 24px;
            background: #000;
            color: white;
            padding: 16px;
            position: relative;
            padding-left: 28px;
            animation: slideIn 0.3s ease;
        }

        .error-message::before {
            content: '';
            position: absolute;
            left: 0;
            top: 0;
            bottom: 0;
            width: 4px;
            background: white;
        }

        @keyframes slideIn {
            from { opacity: 0; transform: translateY(-8px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .error-title {
            font-size: 14px;
            font-weight: 600;
        }

        .error-text {
            font-size: 12px;
            color: #ccc;
            margin-top: 4px;
        }

        .input-group {
            margin-bottom: 24px;
            position: relative;
        }

        .input-label {
            display: block;
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 1.5px;
            color: #444;
            margin-bottom: 12px;
        }

        .input-wrapper {
            position: relative;
        }

        .input-indicator {
            position: absolute;
            left: 0;
            top: 0;
            bottom: 0;
            width: 4px;
            background: transparent;
            transition: background 0.3s;
            z-index: 2;
        }

        .input-icon {
            position: absolute;
            left: 20px;
            top: 50%;
            transform: translateY(-50%);
            width: 20px;
            height: 20px;
            color: #999;
            transition: color 0.2s;
        }

        .form-input {
            width: 100%;
            padding: 16px 16px 16px 56px;
            background: #f5f5f5;
            border: 2px solid #e5e5e5;
            font-size: 14px;
            outline: none;
            transition: all 0.2s;
        }

        .form-input:focus {
            background: white;
            border-color: black;
        }

        .form-input:focus + .input-indicator {
            background: black;
        }

        .form-input:focus ~ .input-icon {
            color: black;
        }

        .toggle-password {
            position: absolute;
            right: 16px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: #999;
            cursor: pointer;
            padding: 4px;
            transition: color 0.2s;
        }

        .toggle-password:hover {
            color: black;
        }

        .toggle-password svg {
            width: 20px;
            height: 20px;
        }

        .label-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 12px;
        }

        .forgot-link {
            font-size: 11px;
            color: #666;
            text-decoration: none;
            transition: color 0.2s;
        }

        .forgot-link:hover {
            color: black;
        }

        .remember-group {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 24px;
        }

        .remember-checkbox {
            width: 16px;
            height: 16px;
            border: 2px solid #ccc;
            cursor: pointer;
        }

        .remember-label {
            font-size: 14px;
            color: #666;
            cursor: pointer;
        }

        .submit-button {
            position: relative;
            width: 100%;
            padding: 20px;
            background: black;
            color: white;
            border: 2px solid black;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 2px;
            cursor: pointer;
            overflow: hidden;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .submit-button:hover {
            background: white;
            color: black;
        }

        .submit-button svg {
            width: 16px;
            height: 16px;
            transition: transform 0.2s;
        }

        .submit-button:hover svg {
            transform: translateX(4px);
        }

        .button-shine {
            position: absolute;
            inset: 0;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.1), transparent);
            transform: translateX(-100%);
            transition: transform 1s;
        }

        .submit-button:hover .button-shine {
            transform: translateX(100%);
        }

        .card-footer {
            margin-top: 32px;
            padding-top: 32px;
            border-top: 1px solid #e5e5e5;
            text-align: center;
        }

        .footer-text {
            font-size: 14px;
            color: #666;
        }

        .footer-link {
            color: black;
            font-weight: 600;
            text-decoration: none;
        }

        .footer-link:hover {
            text-decoration: underline;
        }

        .demo-info {
            margin-top: 24px;
            text-align: center;
        }

        .demo-box {
            display: inline-block;
            background: rgba(255,255,255,0.1);
            backdrop-filter: blur(8px);
            padding: 8px 16px;
            border: 1px solid rgba(255,255,255,0.2);
        }

        .demo-text {
            font-size: 12px;
            color: #999;
        }
    </style>
</head>
<body>
    <div class="background">
        <div class="dot-pattern"></div>
        <div class="blob blob1"></div>
        <div class="blob blob2"></div>
        <div class="blob blob3"></div>
        <div class="grid-pattern"></div>
    </div>

    <div class="hero-section">
        <div>
            <div class="logo-box">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                </svg>
            </div>
            
            <h1 class="hero-title">
                Sistema de<br>
                <span>RiAlto</span>
            </h1>
            
            <p class="hero-subtitle">
                Sistema de Cursos RiAlto.
            </p>
        </div>

        <div class="copyright">
            © 2026 Todos los derechos reservados
        </div>
    </div>

    <div class="form-section">
        <div class="form-container">
            <div class="mobile-logo">
                <div class="mobile-logo-box">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                    </svg>
                </div>
            </div>

            <div class="login-card">
                <div class="card-header">
                    <h2 class="card-title">Iniciar Sesión</h2>
                    <p class="card-subtitle">Ingresa tus credenciales para acceder</p>
                </div>

                <?php if(!empty($error_msg)): ?>
                <div class="error-message">
                    <div class="error-title">Error de autenticación</div>
                    <div class="error-text"><?php echo htmlspecialchars($error_msg); ?></div>
                </div>
                <?php endif; ?>

                <form method="POST" action="">
                    <div class="input-group">
                        <label class="input-label">Correo Electrónico</label>
                        <div class="input-wrapper">
                            <div class="input-indicator"></div>
                            <input type="email" name="correo" class="form-input" placeholder="tu@ejemplo.com" required>
                            <svg class="input-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                            </svg>
                        </div>
                    </div>

                    <div class="input-group">
                        <div class="label-row">
                            <label class="input-label">Contraseña</label>
                            <a href="#" class="forgot-link">¿Olvidaste tu contraseña?</a>
                        </div>
                        <div class="input-wrapper">
                            <div class="input-indicator"></div>
                            <input type="password" name="password" id="password" class="form-input" placeholder="••••••••••" required>
                            <svg class="input-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                            </svg>
                            <button type="button" class="toggle-password" onclick="togglePassword()">
                                <svg id="eye-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                </svg>
                            </button>
                        </div>
                    </div>

                    <div class="remember-group">
                        <input type="checkbox" id="remember" class="remember-checkbox">
                        <label for="remember" class="remember-label">Mantener sesión iniciada</label>
                    </div>

                    <button type="submit" class="submit-button">
                        <span>Acceder al Sistema</span>
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/>
                        </svg>
                        <div class="button-shine"></div>
                    </button>
                </form>

                <div class="card-footer">
                    <p class="footer-text">
                        ¿No tienes una cuenta? 
                        <a href="registro.php" class="footer-link">Crear cuenta</a>
                    </p>
                </div>
            </div>

            <div class="demo-info">
                <div class="demo-box">
                    <p class="demo-text">Sistema de RiAlto</p>
                </div>
            </div>
        </div>
    </div>

    <script>
        function togglePassword() {
            const passwordInput = document.getElementById('password');
            const eyeIcon = document.getElementById('eye-icon');
            
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                eyeIcon.innerHTML = '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/>';
            } else {
                passwordInput.type = 'password';
                eyeIcon.innerHTML = '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>';
            }
        }
    </script>
</body>
</html>

