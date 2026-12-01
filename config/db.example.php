<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$host = 'localhost';$db   = 'siget_db';
$user = 'siget_user';$pass = 'TU_PASSWORD_MYSQL';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user,$pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);
} catch (PDOException $e) {
    die("Error de conexión a la base de datos: " . $e->getMessage());
}

function requerir_login() {
    if (!isset($_SESSION['usuario_id'])) {
        header("Location: login.php");
        exit;
    }
}

function es_admin() {
    return isset($_SESSION['rol']) &&$_SESSION['rol'] === 'Administrador';
}
?>
