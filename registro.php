<?php
require 'config/db.php';
$msg = ''; $err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = trim($_POST['nombre']);
    $email  = trim($_POST['email']);
    $pass   = $_POST['password'];
    try {
        $stmt = $pdo->prepare("INSERT INTO usuarios (nombre, email, password_hash, rol_id) VALUES (?, ?, ?, 2)");
        $stmt->execute([$nombre, $email, password_hash($pass, PASSWORD_DEFAULT)]);
        $msg = "Cuenta creada. Ya puedes iniciar sesión.";
    } catch (PDOException $e) {
        $err = "El correo ya está registrado.";
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registro - SIGET</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-dark d-flex align-items-center vh-100">
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-4">
            <div class="card shadow">
                <div class="card-body p-4">
                    <h4 class="text-center mb-3">Registro de Usuario</h4>
                    <?php if ($msg): ?><div class="alert alert-success py-2"><?= $msg ?></div><?php endif; ?>
                    <?php if ($err): ?><div class="alert alert-danger py-2"><?= $err ?></div><?php endif; ?>
                    <form method="POST">
                        <div class="mb-3"><label class="form-label">Nombre completo</label><input type="text" name="nombre" class="form-control" required></div>
                        <div class="mb-3"><label class="form-label">Correo</label><input type="email" name="email" class="form-control" required></div>
                        <div class="mb-3"><label class="form-label">Contraseña</label><input type="password" name="password" class="form-control" minlength="6" required></div>
                        <button class="btn btn-success w-100">Registrarme</button>
                    </form>
                    <div class="text-center mt-3"><a href="login.php" class="small">Volver al inicio de sesión</a></div>
                </div>
            </div>
        </div>
    </div>
</div>
</body>
</html>
