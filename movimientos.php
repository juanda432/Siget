<?php
require 'config/db.php';
requerir_login();

$msg = ''; $err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $prod_id = (int)($_POST['producto_id'] ?? 0);
    $tipo    = $_POST['tipo'] ?? '';
    $cant    = (int)($_POST['cantidad'] ?? 0);
    $justif  = trim($_POST['justificacion'] ?? '');

    if ($cant <= 0 || !in_array($tipo, ['ENTRADA', 'SALIDA']) || $justif === '') {
        $err = "Datos inválidos: la cantidad debe ser mayor a cero y debe incluir justificación.";
    } else {
        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare("SELECT codigo, stock_actual FROM productos WHERE id = ? AND estado = 'activo' FOR UPDATE");
            $stmt->execute([$prod_id]);
            $prod = $stmt->fetch();

            if (!$prod) {
                throw new Exception("Producto no encontrado o inactivo.");
            }

            $anterior = (int)$prod['stock_actual'];
            if ($tipo === 'SALIDA' && $cant > $anterior) {
                throw new Exception("Stock insuficiente para {$prod['codigo']}. Disponible: $anterior, solicitado: $cant.");
            }

            $resultante = ($tipo === 'ENTRADA') ? ($anterior + $cant) : ($anterior - $cant);

            $pdo->prepare("UPDATE productos SET stock_actual = ? WHERE id = ?")->execute([$resultante, $prod_id]);
            $pdo->prepare("INSERT INTO movimientos (producto_id, tipo, cantidad, stock_anterior, stock_resultante, usuario_id, justificacion) VALUES (?,?,?,?,?,?,?)")
                ->execute([$prod_id, $tipo, $cant, $anterior, $resultante, $_SESSION['usuario_id'], $justif]);

            $pdo->commit();
            $msg = "Movimiento ($tipo) registrado. Nuevo stock de {$prod['codigo']}: $resultante.";
        } catch (Exception $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $err = $e->getMessage();
        }
    }
}

$productos = $pdo->query("SELECT id, codigo, nombre, stock_actual FROM productos WHERE estado='activo' ORDER BY id ASC")->fetchAll();
$movimientos = $pdo->query("
    SELECT m.*, p.codigo, p.nombre AS producto, u.nombre AS usuario
    FROM movimientos m
    JOIN productos p ON m.producto_id = p.id
    JOIN usuarios u ON m.usuario_id = u.id
    ORDER BY m.fecha_hora DESC, m.id DESC
")->fetchAll();

require 'config/header.php';
?>
<h3 class="mb-3">Entradas y Salidas de Inventario</h3>

<?php if ($msg): ?><div class="alert alert-success py-2"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
<?php if ($err): ?><div class="alert alert-danger py-2"><?= htmlspecialchars($err) ?></div><?php endif; ?>

<div class="card mb-4">
    <div class="card-header fw-bold">Registrar Movimiento</div>
    <div class="card-body">
        <form method="POST" class="row g-2">
            <div class="col-12 col-md-4">
                <select name="producto_id" class="form-select form-select-sm" required>
                    <option value="">Seleccione producto...</option>
                    <?php foreach ($productos as $p): ?>
                        <option value="<?= $p['id'] ?>"><?= $p['codigo'] ?> - <?= htmlspecialchars($p['nombre']) ?> (Stock: <?= $p['stock_actual'] ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-6 col-md-2">
                <select name="tipo" class="form-select form-select-sm" required>
                    <option value="ENTRADA">ENTRADA</option>
                    <option value="SALIDA">SALIDA</option>
                </select>
            </div>
            <div class="col-6 col-md-2">
                <input type="number" name="cantidad" min="1" class="form-control form-control-sm" placeholder="Cantidad" required>
            </div>
            <div class="col-12 col-md-3">
                <input type="text" name="justificacion" class="form-control form-control-sm" placeholder="Justificación del movimiento" required>
            </div>
            <div class="col-12 col-md-1">
                <button class="btn btn-primary btn-sm w-100">Guardar</button>
            </div>
        </form>
    </div>
</div>

<h5>Historial de Trazabilidad</h5>
<div class="table-responsive">
<table class="table table-sm table-striped table-bordered bg-white">
    <thead class="table-dark">
        <tr>
            <th>Fecha / Hora</th><th>Producto</th><th>Tipo</th><th>Cant.</th>
            <th>Stock Ant.</th><th>Stock Res.</th><th>Responsable</th><th>Justificación</th>
        </tr>
    </thead>
    <tbody>
    <?php foreach ($movimientos as $m): ?>
        <tr>
            <td class="small"><?= $m['fecha_hora'] ?></td>
            <td><strong><?= htmlspecialchars($m['codigo']) ?></strong> - <?= htmlspecialchars($m['producto']) ?></td>
            <td>
                <span class="badge bg-<?= $m['tipo']==='ENTRADA'?'success':($m['tipo']==='SALIDA'?'danger':'warning text-dark') ?>">
                    <?= $m['tipo'] ?>
                </span>
            </td>
            <td class="fw-bold"><?= $m['cantidad'] ?></td>
            <td><?= $m['stock_anterior'] ?></td>
            <td class="fw-bold"><?= $m['stock_resultante'] ?></td>
            <td><?= htmlspecialchars($m['usuario']) ?></td>
            <td><?= htmlspecialchars($m['justificacion']) ?></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body></html>
