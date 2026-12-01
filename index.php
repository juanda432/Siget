<?php
require 'config/db.php';
requerir_login();

$total_refs    = $pdo->query("SELECT COUNT(*) FROM productos WHERE estado='activo'")->fetchColumn();
$total_unids   = $pdo->query("SELECT COALESCE(SUM(stock_actual),0) FROM productos WHERE estado='activo'")->fetchColumn();
$agotados      = $pdo->query("SELECT COUNT(*) FROM productos WHERE estado='activo' AND stock_actual = 0")->fetchColumn();
$stock_bajo    = $pdo->query("SELECT COUNT(*) FROM productos WHERE estado='activo' AND stock_actual > 0 AND stock_actual <= stock_minimo")->fetchColumn();
$total_movs    = $pdo->query("SELECT COUNT(*) FROM movimientos")->fetchColumn();
$dif_auditoria = $pdo->query("SELECT COUNT(*) FROM detalles_auditoria WHERE diferencia != 0 AND ajustado = 0")->fetchColumn();

require 'config/header.php';
?>
<h3 class="mb-4">Panel de Control - SIGET</h3>
<div class="row g-3">
    <div class="col-6 col-md-4"><div class="card text-bg-primary"><div class="card-body"><h6>Total Referencias</h6><h2><?= $total_refs ?></h2></div></div></div>
    <div class="col-6 col-md-4"><div class="card text-bg-success"><div class="card-body"><h6>Unidades Disponibles</h6><h2><?= $total_unids ?></h2></div></div></div>
    <div class="col-6 col-md-4"><div class="card text-bg-danger"><div class="card-body"><h6>Productos Agotados</h6><h2><?= $agotados ?></h2></div></div></div>
    <div class="col-6 col-md-4"><div class="card text-bg-warning"><div class="card-body"><h6>Existencias Bajas</h6><h2><?= $stock_bajo ?></h2></div></div></div>
    <div class="col-6 col-md-4"><div class="card text-bg-info"><div class="card-body"><h6>Movimientos</h6><h2><?= $total_movs ?></h2></div></div></div>
    <div class="col-6 col-md-4"><div class="card text-bg-secondary"><div class="card-body"><h6>Diferencias Auditoría</h6><h2><?= $dif_auditoria ?></h2></div></div></div>
</div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body></html>
