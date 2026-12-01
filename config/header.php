<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SIGET - El Tornillo Maestro</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="manifest" href="/manifest.json">
    <meta name="theme-color" content="#212529">
    <script>if("serviceWorker" in navigator){navigator.serviceWorker.register("/sw.js");}</script>
</head>
<body class="bg-light">
<nav class="navbar navbar-expand-lg navbar-dark bg-dark mb-4">
  <div class="container-fluid">
    <a class="navbar-brand fw-bold" href="index.php">🔩 SIGET</a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menuNav">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="menuNav">
      <ul class="navbar-nav me-auto">
        <li class="nav-item"><a class="nav-link" href="index.php">Dashboard</a></li>
        <li class="nav-item"><a class="nav-link" href="productos.php">Productos</a></li>
        <li class="nav-item"><a class="nav-link" href="movimientos.php">Movimientos</a></li>
        <li class="nav-item"><a class="nav-link" href="auditorias.php">Auditoría Física</a></li>
      </ul>
      <span class="navbar-text text-white me-3 small">
        <?= htmlspecialchars($_SESSION['nombre'] ?? '') ?> (<strong><?= htmlspecialchars($_SESSION['rol'] ?? '') ?></strong>)
      </span>
      <a href="logout.php" class="btn btn-outline-danger btn-sm">Salir</a>
    </div>
  </div>
</nav>
<div class="container pb-5">
