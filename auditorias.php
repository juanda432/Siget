<?php
require 'config/db.php';
requerir_login();

$msg = ''; $err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['registrar_conteo'])) {
        $prod_id = (int)$_POST['producto_id'];
        $conteo  = (int)$_POST['conteo_fisico'];
        $obs     = trim($_POST['observaciones'] ?? '');

        if ($conteo < 0) {
            $err = "El conteo físico no puede ser negativo.";
        } else {
            $stmt = $pdo->prepare("SELECT stock_actual FROM productos WHERE id = ?");
            $stmt->execute([$prod_id]);
            $stock_sys = (int)$stmt->fetchColumn();
            $diff = $conteo - $stock_sys;

            $pdo->beginTransaction();
            $pdo->prepare("INSERT INTO auditorias (usuario_id, estado, observaciones) VALUES (?, ?, ?)")
                ->execute([$_SESSION['usuario_id'], $diff === 0 ? 'CERRADA' : 'PENDIENTE', $obs]);
            $aud_id = $pdo->lastInsertId();

            $pdo->prepare("INSERT INTO detalles_auditoria (auditoria_id, producto_id, stock_sistema, conteo_fisico, diferencia, ajustado) VALUES (?,?,?,?,?,?)")
                ->execute([$aud_id, $prod_id, $stock_sys, $conteo, $diff, $diff === 0 ? 1 : 0]);
            $pdo->commit();

            $msg = "Conteo registrado. Diferencia detectada: $diff (El inventario NO fue modificado automáticamente).";
        }
    } elseif (isset($_POST['autorizar_ajuste'])) {
        if (!es_admin()) {
            $err = "Acceso denegado: Solo un Administrador puede autorizar ajustes de inventario.";
        } else {
            $det_id = (int)$_POST['detalle_id'];
            try {
                $pdo->beginTransaction();
                $stmt = $pdo->prepare("SELECT d.*, p.stock_actual, p.codigo FROM detalles_auditoria d JOIN productos p ON d.producto_id = p.id WHERE d.id = ? AND d.ajustado = 0 FOR UPDATE");
                $stmt->execute([$det_id]);
                $det = $stmt->fetch();

                if (!$det) throw new Exception("Este ajuste ya fue aplicado o no existe.");

                $anterior   = (int)$det['stock_actual'];
                $resultante = (int)$det['conteo_fisico'];
                $cant_mov   = abs($resultante - $anterior);

                $pdo->prepare("UPDATE productos SET stock_actual = ? WHERE id = ?")->execute([$resultante, $det['producto_id']]);
                if ($cant_mov > 0) {
                    $pdo->prepare("INSERT INTO movimientos (producto_id, tipo, cantidad, stock_anterior, stock_resultante, usuario_id, justificacion) VALUES (?, 'AJUSTE', ?, ?, ?, ?, ?)")
                        ->execute([$det['producto_id'], $cant_mov, $anterior, $resultante, $_SESSION['usuario_id'], "Ajuste autorizado por auditoría #{$det['auditoria_id']} (Dif: {$det['diferencia']})"]);
                }
                $pdo->prepare("UPDATE detalles_auditoria SET ajustado = 1 WHERE id = ?")->execute([$det_id]);
                $pdo->prepare("UPDATE auditorias SET estado = 'AJUSTADA', autorizado_por = ?, fecha_autorizacion = NOW() WHERE id = ?")
                    ->execute([$_SESSION['usuario_id'], $det['auditoria_id']]);

                $pdo->commit();
                $msg = "Ajuste autorizado para {$det['codigo']}. Stock actualizado a $resultante.";
            } catch (Exception $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                $err = $e->getMessage();
            }
        }
    }
}

$productos = $pdo->query("SELECT id, codigo, nombre, stock_actual FROM productos WHERE estado='activo' ORDER BY id ASC")->fetchAll();
$auditorias = $pdo->query("
    SELECT d.*, a.fecha_hora, a.estado, a.observaciones, p.codigo, p.nombre AS producto,
           u1.nombre AS auditor, u2.nombre AS autorizador
    FROM detalles_auditoria d
    JOIN auditorias a ON d.auditoria_id = a.id
    JOIN productos p ON d.producto_id = p.id
    JOIN usuarios u1 ON a.usuario_id = u1.id
    LEFT JOIN usuarios u2 ON a.autorizado_por = u2.id
    ORDER BY a.fecha_hora DESC
")->fetchAll();

require 'config/header.php';
?>
<h3 class="mb-3">Auditoría Física de Inventario</h3>

<?php if ($msg): ?><div class="alert alert-success py-2"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
<?php if ($err): ?><div class="alert alert-danger py-2"><?= htmlspecialchars($err) ?></div><?php endif; ?>

<div class="card mb-4">
    <div class="card-header fw-bold">Registrar Conteo Físico</div>
    <div class="card-body">
        <form method="POST" class="row g-2">
            <input type="hidden" name="registrar_conteo" value="1">
            <div class="col-12 col-md-4">
                <select name="producto_id" class="form-select form-select-sm" required>
                    <option value="">Seleccione producto...</option>
                    <?php foreach ($productos as $p): ?>
                        <option value="<?= $p['id'] ?>"><?= $p['codigo'] ?> - <?= htmlspecialchars($p['nombre']) ?> (Sistema: <?= $p['stock_actual'] ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-6 col-md-2">
                <input type="number" name="conteo_fisico" min="0" class="form-control form-control-sm" placeholder="Conteo físico" required>
            </div>
            <div class="col-12 col-md-4">
                <input type="text" name="observaciones" class="form-control form-control-sm" placeholder="Observaciones del conteo" required>
            </div>
            <div class="col-6 col-md-2">
                <button class="btn btn-primary btn-sm w-100">Registrar Conteo</button>
            </div>
        </form>
    </div>
</div>

<h5>Historial de Conteos y Diferencias</h5>
<div class="table-responsive">
<table class="table table-sm table-striped table-bordered bg-white align-middle">
    <thead class="table-dark">
        <tr>
            <th>Fecha</th><th>Producto</th><th>Sistema</th><th>Físico</th><th>Diferencia</th>
            <th>Auditor</th><th>Estado</th><th>Acción</th>
        </tr>
    </thead>
    <tbody>
    <?php foreach ($auditorias as $a): ?>
        <tr>
            <td class="small"><?= $a['fecha_hora'] ?></td>
            <td><strong><?= htmlspecialchars($a['codigo']) ?></strong> - <?= htmlspecialchars($a['producto']) ?></td>
            <td><?= $a['stock_sistema'] ?></td>
            <td><?= $a['conteo_fisico'] ?></td>
            <td class="fw-bold <?= $a['diferencia'] != 0 ? 'text-danger' : 'text-success' ?>"><?= $a['diferencia'] ?></td>
            <td><?= htmlspecialchars($a['auditor']) ?></td>
            <td>
                <span class="badge bg-<?= $a['estado']==='PENDIENTE'?'warning text-dark':'success' ?>"><?= $a['estado'] ?></span>
                <?php if ($a['autorizador']): ?><div class="small text-muted">Por: <?= htmlspecialchars($a['autorizador']) ?></div><?php endif; ?>
            </td>
            <td>
                <?php if (!$a['ajustado'] && $a['diferencia'] != 0): ?>
                    <form method="POST" class="d-inline">
                        <input type="hidden" name="autorizar_ajuste" value="1">
                        <input type="hidden" name="detalle_id" value="<?= $a['id'] ?>">
                        <button class="btn btn-sm btn-warning py-0">Autorizar Ajuste</button>
                    </form>
                <?php else: ?>
                    <span class="text-muted small">Sin acción</span>
                <?php endif; ?>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body></html>
