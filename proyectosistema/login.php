<?php
session_start();

// Si ya está logueado, redirigir al dashboard
if (isset($_SESSION['usuario_id'])) {
    header('Location: dashboard.php');
    exit();
}

// Manejar el login
$error = '';
$email_value = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    $email_value = htmlspecialchars($email);
    
    // Validaciones básicas
    if (empty($email) || empty($password)) {
        $error = 'Por favor ingresa tu correo y contraseña';
    } else {
        require_once 'config/database.php';
        $conn = conectarDB();
        
        // Buscar usuario activo
        $sql = "SELECT * FROM usuarios WHERE email = ? AND estado = 'activo'";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($usuario = $result->fetch_assoc()) {
            // Verificar contraseña
            if (password_verify($password, $usuario['password'])) {
                // Actualizar último acceso
                $update_sql = "UPDATE usuarios SET ultimo_acceso = NOW() WHERE id = ?";
                $update_stmt = $conn->prepare($update_sql);
                $update_stmt->bind_param("i", $usuario['id']);
                $update_stmt->execute();
                
                // Iniciar sesión
                $_SESSION['usuario_id'] = $usuario['id'];
                $_SESSION['usuario_nombre'] = $usuario['nombre'];
                $_SESSION['usuario_email'] = $usuario['email'];
                $_SESSION['usuario_rol'] = $usuario['rol'];
                
                // Registrar en auditoría
                $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
                $audit_sql = "INSERT INTO auditoria (usuario_id, tabla_afectada, accion, registro_id, ip_address, user_agent) 
                             VALUES (?, 'usuarios', 'LOGIN', ?, ?, ?)";
                $audit_stmt = $conn->prepare($audit_sql);
                $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';
                $audit_stmt->bind_param("iiss", $usuario['id'], $usuario['id'], $ip, $user_agent);
                $audit_stmt->execute();
                
                // Redirigir según rol o URL anterior
                $redirect_url = $_SESSION['redirect_url'] ?? 'dashboard.php';
                unset($_SESSION['redirect_url']);
                
                header('Location: ' . $redirect_url . '?msg=login_success');
                exit();
            } else {
                $error = 'Contraseña incorrecta';
            }
        } else {
            $error = 'Usuario no encontrado o inactivo';
        }
        
        $stmt->close();
        $conn->close();
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar Sesión - Sistema de Inscripción</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
            position: relative;
            overflow: hidden;
        }
        
        body:before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1440 320"><path fill="%23ffffff" fill-opacity="0.1" d="M0,96L48,112C96,128,192,160,288,160C384,160,480,128,576,112C672,96,768,96,864,112C960,128,1056,160,1152,160C1248,160,1344,128,1392,112L1440,96L1440,320L1392,320C1344,320,1248,320,1152,320C1056,320,960,320,864,320C768,320,672,320,576,320C480,320,384,320,288,320C192,320,96,320,48,320L0,320Z"></path></svg>') no-repeat bottom;
            background-size: cover;
            opacity: 0.1;
        }
        
        .login-container {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 25px;
            box-shadow: 0 25px 50px rgba(0,0,0,0.2);
            width: 100%;
            max-width: 500px;
            overflow: hidden;
            position: relative;
            z-index: 1;
            border: 1px solid rgba(255,255,255,0.2);
        }
        
        .login-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 50px 40px;
            text-align: center;
            position: relative;
            overflow: hidden;
        }
        
        .login-header:before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            right: -50%;
            bottom: -50%;
            background: radial-gradient(circle, rgba(255,255,255,0.1) 1px, transparent 1px);
            background-size: 50px 50px;
            opacity: 0.3;
            animation: moveBackground 20s linear infinite;
        }
        
        @keyframes moveBackground {
            0% { transform: translate(0, 0) rotate(0deg); }
            100% { transform: translate(-50px, -50px) rotate(360deg); }
        }
        
        .logo-login {
            font-size: 4em;
            margin-bottom: 20px;
            display: inline-block;
            background: rgba(255,255,255,0.2);
            width: 100px;
            height: 100px;
            line-height: 100px;
            border-radius: 50%;
            backdrop-filter: blur(5px);
            border: 2px solid rgba(255,255,255,0.3);
        }
        
        .login-header h1 {
            font-size: 2.2em;
            margin-bottom: 10px;
            font-weight: 700;
        }
        
        .login-header p {
            opacity: 0.9;
            font-size: 1.1em;
        }
        
        .login-body {
            padding: 50px 40px;
        }
        
        .form-group {
            margin-bottom: 30px;
            position: relative;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 10px;
            color: #2c3e50;
            font-weight: 600;
            font-size: 0.95em;
        }
        
        .input-with-icon {
            position: relative;
        }
        
        .input-icon {
            position: absolute;
            left: 20px;
            top: 50%;
            transform: translateY(-50%);
            color: #667eea;
            font-size: 1.2em;
            z-index: 1;
        }
        
        .form-control {
            width: 100%;
            padding: 18px 20px 18px 55px;
            border: 2px solid #e1e5eb;
            border-radius: 15px;
            font-size: 16px;
            transition: all 0.3s ease;
            background: #f8f9fa;
            color: #2c3e50;
        }
        
        .form-control:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 4px rgba(102, 126, 234, 0.1);
            outline: none;
            background: white;
        }
        
        .password-toggle {
            position: absolute;
            right: 20px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: #6c757d;
            cursor: pointer;
            font-size: 1.2em;
            padding: 5px;
        }
        
        .password-toggle:hover {
            color: #667eea;
        }
        
        .btn-login {
            width: 100%;
            padding: 18px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 15px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
            margin-top: 10px;
        }
        
        .btn-login:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 20px rgba(102, 126, 234, 0.3);
        }
        
        .btn-login:active {
            transform: translateY(-1px);
        }
        
        .error-message {
            background: linear-gradient(135deg, #ff6b6b 0%, #ee5a52 100%);
            color: white;
            padding: 18px 25px;
            border-radius: 15px;
            margin-bottom: 30px;
            display: flex;
            align-items: center;
            gap: 15px;
            animation: slideIn 0.5s ease;
        }
        
        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .error-message i {
            font-size: 1.3em;
        }
        
        .login-footer {
            text-align: center;
            margin-top: 40px;
            color: #6c757d;
            font-size: 0.95em;
        }
        
        .login-footer a {
            color: #667eea;
            text-decoration: none;
            font-weight: 600;
            transition: color 0.3s ease;
        }
        
        .login-footer a:hover {
            color: #764ba2;
            text-decoration: underline;
        }
        
        .system-info {
            display: flex;
            justify-content: space-between;
            margin-top: 25px;
            padding-top: 25px;
            border-top: 1px solid #e9ecef;
            font-size: 0.85em;
            color: #adb5bd;
        }
        
        .pulse {
            display: inline-block;
            width: 10px;
            height: 10px;
            background: #2ecc71;
            border-radius: 50%;
            margin-right: 8px;
            animation: pulse 2s infinite;
        }
        
        @keyframes pulse {
            0% {
                transform: scale(0.95);
                box-shadow: 0 0 0 0 rgba(46, 204, 113, 0.7);
            }
            
            70% {
                transform: scale(1);
                box-shadow: 0 0 0 10px rgba(46, 204, 113, 0);
            }
            
            100% {
                transform: scale(0.95);
                box-shadow: 0 0 0 0 rgba(46, 204, 113, 0);
            }
        }
        
        /* Responsive */
        @media (max-width: 576px) {
            .login-container {
                border-radius: 20px;
            }
            
            .login-header {
                padding: 40px 30px;
            }
            
            .login-body {
                padding: 40px 30px;
            }
            
            .logo-login {
                font-size: 3em;
                width: 80px;
                height: 80px;
                line-height: 80px;
            }
            
            .login-header h1 {
                font-size: 1.8em;
            }
        }
        
        /* Efectos de entrada */
        .form-group {
            animation: fadeInUp 0.6s ease forwards;
            opacity: 0;
        }
        
        .form-group:nth-child(1) { animation-delay: 0.1s; }
        .form-group:nth-child(2) { animation-delay: 0.2s; }
        
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        /* Recordar contraseña */
        .remember-forgot {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            font-size: 0.9em;
        }
        
        .remember-me {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .remember-me input[type="checkbox"] {
            width: 18px;
            height: 18px;
            accent-color: #667eea;
        }
        
        .forgot-password {
            color: #667eea;
            text-decoration: none;
            font-weight: 500;
        }
        
        .forgot-password:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-header">
            <div class="logo-login">🎓</div>
            <h1>Sistema de Inscripción</h1>
            <p>Acceso al Panel de Administración</p>
        </div>
        
        <div class="login-body">
            <?php if ($error): ?>
            <div class="error-message">
                <i class="fas fa-exclamation-circle"></i>
                <div><?php echo htmlspecialchars($error); ?></div>
            </div>
            <?php endif; ?>
            
            <?php if (isset($_GET['msg']) && $_GET['msg'] == 'logout'): ?>
            <div style="
                background: linear-gradient(135deg, #2ecc71 0%, #27ae60 100%);
                color: white;
                padding: 18px 25px;
                border-radius: 15px;
                margin-bottom: 30px;
                display: flex;
                align-items: center;
                gap: 15px;
                animation: slideIn 0.5s ease;
            ">
                <i class="fas fa-check-circle"></i>
                <div>Sesión cerrada exitosamente. ¡Vuelve pronto!</div>
            </div>
            <?php endif; ?>
            
            <?php if (isset($_GET['msg']) && $_GET['msg'] == 'timeout'): ?>
            <div style="
                background: linear-gradient(135deg, #f39c12 0%, #e67e22 100%);
                color: white;
                padding: 18px 25px;
                border-radius: 15px;
                margin-bottom: 30px;
                display: flex;
                align-items: center;
                gap: 15px;
                animation: slideIn 0.5s ease;
            ">
                <i class="fas fa-clock"></i>
                <div>Sesión expirada. Por favor, inicia sesión nuevamente.</div>
            </div>
            <?php endif; ?>
            
            <form method="POST" action="" id="loginForm">
                <div class="form-group">
                    <label for="email">Correo Electrónico</label>
                    <div class="input-with-icon">
                        <i class="fas fa-envelope input-icon"></i>
                        <input type="email" 
                               id="email" 
                               name="email" 
                               class="form-control" 
                               placeholder="usuario@ejemplo.com" 
                               required 
                               autofocus
                               value="<?php echo $email_value; ?>"
                               autocomplete="email">
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="password">Contraseña</label>
                    <div class="input-with-icon">
                        <i class="fas fa-lock input-icon"></i>
                        <input type="password" 
                               id="password" 
                               name="password" 
                               class="form-control" 
                               placeholder="Ingresa tu contraseña" 
                               required
                               autocomplete="current-password">
                        <button type="button" class="password-toggle" id="togglePassword">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                </div>
                
                <div class="remember-forgot">
                    <label class="remember-me">
                        <input type="checkbox" name="remember" id="remember">
                        <span>Recordarme</span>
                    </label>
                    <a href="#" class="forgot-password" id="forgotPassword">
                        ¿Olvidaste tu contraseña?
                    </a>
                </div>
                
                <button type="submit" class="btn-login" id="loginButton">
                    <i class="fas fa-sign-in-alt"></i> Iniciar Sesión
                </button>
            </form>
            
            <div class="login-footer">
                <p>¿Primera vez en el sistema? <a href="setup.php">Configurar sistema</a></p>
                <div class="system-info">
                    <div>
                        <span class="pulse"></span> Sistema operativo
                    </div>
                    <div>
                        v1.0.0 • <?php echo date('Y'); ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/js/all.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Mostrar/ocultar contraseña
            const togglePassword = document.getElementById('togglePassword');
            const passwordInput = document.getElementById('password');
            const loginForm = document.getElementById('loginForm');
            const loginButton = document.getElementById('loginButton');
            
            togglePassword.addEventListener('click', function() {
                const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
                passwordInput.setAttribute('type', type);
                this.innerHTML = type === 'password' ? '<i class="fas fa-eye"></i>' : '<i class="fas fa-eye-slash"></i>';
            });
            
            // Validación del formulario
            loginForm.addEventListener('submit', function(e) {
                const email = document.getElementById('email').value.trim();
                const password = document.getElementById('password').value.trim();
                
                if (!email || !password) {
                    e.preventDefault();
                    alert('Por favor completa todos los campos');
                    return false;
                }
                
                if (!isValidEmail(email)) {
                    e.preventDefault();
                    alert('Por favor ingresa un correo electrónico válido');
                    return false;
                }
                
                // Cambiar texto del botón durante el envío
                loginButton.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Procesando...';
                loginButton.disabled = true;
                
                // Simular tiempo de carga (solo para demostración)
                setTimeout(() => {
                    loginButton.innerHTML = '<i class="fas fa-sign-in-alt"></i> Iniciar Sesión';
                    loginButton.disabled = false;
                }, 2000);
            });
            
            // Función para validar email
            function isValidEmail(email) {
                const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                return re.test(email);
            }
            
            // Recordar usuario con localStorage
            const rememberCheckbox = document.getElementById('remember');
            const emailField = document.getElementById('email');
            
            // Cargar email guardado si existe
            if (localStorage.getItem('rememberedEmail')) {
                emailField.value = localStorage.getItem('rememberedEmail');
                rememberCheckbox.checked = true;
            }
            
            // Guardar email si está marcado "recordar"
            rememberCheckbox.addEventListener('change', function() {
                if (this.checked && emailField.value) {
                    localStorage.setItem('rememberedEmail', emailField.value);
                } else {
                    localStorage.removeItem('rememberedEmail');
                }
            });
            
            // Forgot password modal
            document.getElementById('forgotPassword').addEventListener('click', function(e) {
                e.preventDefault();
                showForgotPasswordModal();
            });
            
            function showForgotPasswordModal() {
                const modal = document.createElement('div');
                modal.style.cssText = `
                    position: fixed;
                    top: 0;
                    left: 0;
                    right: 0;
                    bottom: 0;
                    background: rgba(0,0,0,0.5);
                    display: flex;
                    justify-content: center;
                    align-items: center;
                    z-index: 1000;
                    backdrop-filter: blur(5px);
                `;
                
                modal.innerHTML = `
                    <div style="
                        background: white;
                        border-radius: 20px;
                        padding: 40px;
                        max-width: 500px;
                        width: 90%;
                        box-shadow: 0 20px 40px rgba(0,0,0,0.2);
                        animation: modalIn 0.3s ease;
                    ">
                        <h2 style="color: #2c3e50; margin-bottom: 20px; display: flex; align-items: center; gap: 15px;">
                            <i class="fas fa-key" style="color: #667eea;"></i>
                            Recuperar Contraseña
                        </h2>
                        <p style="color: #6c757d; margin-bottom: 25px;">
                            Ingresa tu correo electrónico y te enviaremos un enlace para restablecer tu contraseña.
                        </p>
                        <div style="margin-bottom: 25px;">
                            <input type="email" 
                                   id="recoveryEmail" 
                                   placeholder="tu@correo.com" 
                                   style="
                                        width: 100%;
                                        padding: 15px;
                                        border: 2px solid #e1e5eb;
                                        border-radius: 10px;
                                        font-size: 16px;
                                   ">
                        </div>
                        <div style="display: flex; gap: 15px; justify-content: flex-end;">
                            <button type="button" id="cancelRecovery" style="
                                padding: 12px 25px;
                                border: 2px solid #e1e5eb;
                                background: white;
                                color: #6c757d;
                                border-radius: 10px;
                                font-weight: 600;
                                cursor: pointer;
                            ">
                                Cancelar
                            </button>
                            <button type="button" id="sendRecovery" style="
                                padding: 12px 25px;
                                background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                                color: white;
                                border: none;
                                border-radius: 10px;
                                font-weight: 600;
                                cursor: pointer;
                            ">
                                <i class="fas fa-paper-plane"></i> Enviar Enlace
                            </button>
                        </div>
                    </div>
                `;
                
                document.body.appendChild(modal);
                
                // Cerrar modal
                modal.querySelector('#cancelRecovery').addEventListener('click', () => {
                    document.body.removeChild(modal);
                });
                
                modal.addEventListener('click', (e) => {
                    if (e.target === modal) {
                        document.body.removeChild(modal);
                    }
                });
                
                // Enviar recuperación
                modal.querySelector('#sendRecovery').addEventListener('click', () => {
                    const email = modal.querySelector('#recoveryEmail').value;
                    if (!email || !isValidEmail(email)) {
                        alert('Por favor ingresa un correo electrónico válido');
                        return;
                    }
                    
                    alert('Se ha enviado un enlace de recuperación a: ' + email);
                    document.body.removeChild(modal);
                });
            }
            
            // Efectos de entrada
            const inputs = document.querySelectorAll('.form-control');
            inputs.forEach(input => {
                input.addEventListener('focus', function() {
                    this.parentElement.style.transform = 'translateY(-2px)';
                });
                
                input.addEventListener('blur', function() {
                    this.parentElement.style.transform = 'translateY(0)';
                });
            });
        });
    </script>
</body>
</html>