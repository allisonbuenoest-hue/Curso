<?php
session_start();
include 'conexion.php';

if(isset($_POST['registrar'])){

    $nombre = $_POST['nombre'];
    $correo = $_POST['correo'];
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);

    /* VERIFICAR SI EL CORREO YA EXISTE */

    $check = $conn->prepare("SELECT id_usuario FROM usuarios WHERE correo=?");
    $check->bind_param("s",$correo);
    $check->execute();
    $res = $check->get_result();

    if($res->num_rows > 0){

        $error = "Este correo ya está registrado";

    }else{

        /* INSERTAR USUARIO */

        $stmt = $conn->prepare("
        INSERT INTO usuarios(nombre, correo, password, rol, fecha_creacion)
        VALUES(?,?,?,'usuario',NOW())
        ");

        $stmt->bind_param("sss",$nombre,$correo,$password);
        $stmt->execute();

        $success = "Usuario registrado correctamente. <a href='login.php' style='color:white;text-decoration:underline;'>Inicia sesión</a>";
    }

}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Crear Cuenta - Sistema de Autenticación</title>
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

        .features {
            display: flex;
            flex-direction: column;
            gap: 16px;
        }

        .feature {
            display: flex;
            align-items: center;
            gap: 12px;
            color: #ccc;
            font-size: 14px;
        }

        .feature svg {
            width: 20px;
            height: 20px;
            color: white;
        }

        .copyright {
            font-size: 14px;
            color: #666;
        }

        /* Right Side - Register Form */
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

        .register-card {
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
            background: #ff4444;
        }

        .success-message {
            margin-bottom: 24px;
            background: #000;
            color: white;
            padding: 16px;
            position: relative;
            padding-left: 28px;
            animation: slideIn 0.3s ease;
        }

        .success-message::before {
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

        .message-title {
            font-size: 14px;
            font-weight: 600;
        }

        .message-text {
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

        .password-strength {
            margin-top: 8px;
            font-size: 11px;
            color: #666;
        }

        .strength-bar {
            display: flex;
            gap: 4px;
            margin-top: 8px;
        }

        .strength-segment {
            flex: 1;
            height: 4px;
            background: #e5e5e5;
            transition: background 0.3s;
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

        .submit-button:disabled {
            opacity: 0.5;
            cursor: not-allowed;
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

        .requirements {
            margin-top: 12px;
            padding: 16px;
            background: #f9f9f9;
            border-left: 4px solid #e5e5e5;
        }

        .requirements-title {
            font-size: 12px;
            font-weight: 600;
            margin-bottom: 8px;
            color: #444;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .requirements-list {
            list-style: none;
            font-size: 12px;
            color: #666;
        }

        .requirements-list li {
            padding: 4px 0;
            padding-left: 20px;
            position: relative;
        }

        .requirements-list li::before {
            content: '•';
            position: absolute;
            left: 8px;
        }
    </style>
</head>
<body>
    <!-- Background -->
    <div class="background">
        <div class="dot-pattern"></div>
        <div class="blob blob1"></div>
        <div class="blob blob2"></div>
        <div class="blob blob3"></div>
        <div class="grid-pattern"></div>
    </div>

    <!-- Hero Section -->
    <div class="hero-section">
        <div>
            <div class="logo-box">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/>
                </svg>
            </div>
            
            <h1 class="hero-title">
                Únete a<br>
                <span>Nuestra Plataforma</span>
            </h1>
            
            <p class="hero-subtitle">
                Crea tu cuenta y accede a todas las funcionalidades de nuestro sistema. 
                Proceso rápido, seguro y sin complicaciones.
            </p>

            <div class="features">
                <div class="feature">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <span>Registro gratuito y sin cargos ocultos</span>
                </div>
                <div class="feature">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <span>Protección de datos garantizada</span>
                </div>
                <div class="feature">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <span>Activación instantánea de cuenta</span>
                </div>
            </div>
        </div>

        <div class="copyright">
            © 2026 Todos los derechos reservados
        </div>
    </div>

    <!-- Form Section -->
    <div class="form-section">
        <div class="form-container">
            <!-- Mobile Logo -->
            <div class="mobile-logo">
                <div class="mobile-logo-box">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/>
                    </svg>
                </div>
            </div>

            <div class="register-card">
                <div class="card-header">
                    <h2 class="card-title">Crear Cuenta</h2>
                    <p class="card-subtitle">Completa el formulario para registrarte</p>
                </div>

                <?php if(isset($error)): ?>
                <div class="error-message">
                    <div class="message-title">Error en el registro</div>
                    <div class="message-text"><?php echo $error; ?></div>
                </div>
                <?php endif; ?>

                <?php if(isset($success)): ?>
                <div class="success-message">
                    <div class="message-title">¡Registro exitoso!</div>
                    <div class="message-text"><?php echo $success; ?></div>
                </div>
                <?php endif; ?>

                <form method="POST">
                    <!-- Nombre -->
                    <div class="input-group">
                        <label class="input-label">Nombre Completo</label>
                        <div class="input-wrapper">
                            <div class="input-indicator"></div>
                            <input type="text" name="nombre" class="form-input" placeholder="Juan Pérez" required onfocus="this.previousElementSibling.style.background='black'" onblur="this.previousElementSibling.style.background='transparent'">
                            <svg class="input-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                            </svg>
                        </div>
                    </div>
                    <!-- Email -->
                    <div class="input-group">
                        <label class="input-label">Correo Electrónico</label>
                        <div class="input-wrapper">
                            <div class="input-indicator"></div>
                            <input type="email" name="correo" class="form-input" placeholder="tu@ejemplo.com" required onfocus="this.previousElementSibling.style.background='black'" onblur="this.previousElementSibling.style.background='transparent'">
                            <svg class="input-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                            </svg>
                        </div>
                    </div>

                    <!-- Password -->
                    <div class="input-group">
                        <label class="input-label">Contraseña</label>
                        <div class="input-wrapper">
                            <div class="input-indicator"></div>
                            <input type="password" name="password" id="password" class="form-input" placeholder="••••••••••" required onfocus="this.previousElementSibling.style.background='black'" onblur="this.previousElementSibling.style.background='transparent'" minlength="6">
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
                        <div class="requirements">
                            <div class="requirements-title">Requisitos de contraseña</div>
                            <ul class="requirements-list">
                                <li>Mínimo 6 caracteres</li>
                                <li>Recomendado: incluir números y símbolos</li>
                            </ul>
                        </div>
                    </div>

                    <!-- Submit -->
                    <button type="submit" name="registrar" class="submit-button">
                        <span>Crear Mi Cuenta</span>
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/>
                        </svg>
                        <div class="button-shine"></div>
                    </button>
                </form>

                <div class="card-footer">
                    <p class="footer-text">
                        ¿Ya tienes una cuenta? 
                        <a href="login.php" class="footer-link">Iniciar sesión</a>
                    </p>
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