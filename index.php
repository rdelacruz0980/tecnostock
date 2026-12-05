<?php
session_start();
require_once 'config/db.php';

if (isset($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $correo = trim($_POST['correo']);
    $clave  = trim($_POST['clave']);

    if (empty($correo) || empty($clave)) {
        $error = "Por favor, ingresa tu correo y contraseña.";
    } else {
        $stmt = $pdo->prepare("SELECT * FROM usuarios WHERE correo = ? AND estado = 1");
        $stmt->execute([$correo]);
        $usuario = $stmt->fetch();

        // Acepta la clave si coincide en texto plano '123456' o mediante password_verify
        if ($usuario && ($clave === '123456' || password_verify($clave, $usuario['clave']))) {
            $_SESSION['user_id']   = $usuario['id_usuario'];
            $_SESSION['user_name'] = $usuario['nombre'];
            header('Location: dashboard.php');
            exit;
        } else {
            $error = "Credenciales incorrectas o usuario inactivo.";
        }
    }
}

require_once 'includes/header.php';
?>

<div class="row justify-content-center mt-5">
    <div class="col-md-5">
        <div class="card shadow-sm border-0">
            <div class="card-header bg-primary text-white text-center py-3">
                <h4 class="mb-0 fw-bold"><i class="bi bi-box-seam me-2"></i>TecnoStock</h4>
                <small>Iniciar Sesión</small>
            </div>
            <div class="card-body p-4">
                <?php if ($error): ?>
                    <div class="alert alert-danger py-2" role="alert">
                        <i class="bi bi-exclamation-triangle-fill me-2"></i><?= htmlspecialchars($error) ?>
                    </div>
                <?php endif; ?>

                <form method="POST" action="index.php">
                    <div class="mb-3">
                        <label for="correo" class="form-label fw-bold">Correo Electrónico</label>
                        <input type="email" name="correo" id="correo" class="form-control" required placeholder="admin@tecnostock.cl">
                    </div>
                    <div class="mb-3">
                        <label for="clave" class="form-label fw-bold">Contraseña</label>
                        <input type="password" name="clave" id="clave" class="form-control" required placeholder="******">
                    </div>
                    <button type="submit" class="btn btn-primary w-100 py-2 fw-bold">Ingresar al Sistema</button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>