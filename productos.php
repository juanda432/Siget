<?php
require 'config/db.php';
requerir_login();

$msg = ''; $err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && es_admin()) {
    if (isset($_POST['crear'])) {
        try {
            $stmt = $pdo->prepare("INSERT INTO productos (codigo, nombre, categoria_id, medida, material, unidad_medida, precio_compra, precio_venta, stock_actual, stock_minimo) VALUES (?,?,?,?,?,?,?,?,?,?)");
            $stmt->execute([
                strtoupper(trim($_POST['codigo'])), trim($_POST['nombre']), $_POST['categoria_id'],
                trim($_POST['medida']), trim($_POST['material']), $_POST['unidad_medida'],
                $_POST['precio_compra'], $_POST['precio_venta'], $_POST['stock_actual'], $_POST['stock_minimo']
            ]);
            $msg = "Producto registrado correctamente.";
        } catch (PDOException $e) {
            $err = "Error: El código ya existe o hay datos inválidos.";
        }
    } elseif (isset($_POST['toggle_estado'])) {
        $nuevo = $_POST['estado_actual'] === 'activo' ? 'inactivo' : 'activo';
        $pdo->prepare("UPDATE productos SET estado = ? WHERE id = ?")->execute([$nuevo, $_POST['id']]);
        $msg = "Estado del producto actualizado.";
    }
}

$busqueda = trim($_GET['q'] ?? '');
$sql = "SELECT p.*, c.nombre AS categoria FROM productos p JOIN categorias c ON p.categoria_id = c.id";
$params = [];
if ($busqueda !== '') {
    $sql .= " WHERE p.codigo LIKE ? OR p.nombre LIKE ? OR c.nombre LIKE ?";
    $params = ["%$busqueda%", "%$busqueda%", "%$busqueda%"];
}
$sql .= " ORDER BY p.id ASC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$productos = $stmt->fetchAll();
$categorias = $pdo->query("SELECT * FROM categorias ORDER BY nombre")->fetchAll();

require 'config/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <h3>Catálogo de Productos</h3>
    <form class="d-flex gap-2" method="GET">
        <input type="text" name="q" class="form-control form-control-sm" placeholder="Buscar código o nombre..." value="<?= htmlspecialchars($busqueda) ?>">
        <button class="btn btn-sm btn-primary">Buscar</button>
    </form>
</div>

<?php if ($msg): ?><div class="alert alert-success py-2"><?= $msg ?></div><?php endif; ?>
<?php if ($err): ?><div class="alert alert-danger py-2"><?= $err ?></div><?php endif; ?>

<?php if (es_admin()): ?>
<div class="card mb-4">
    <div class="card-header fw-bold">Registrar Nueva Referencia</div>
    <div class="card-body">
        <form method="POST" class="row g-2">
            <input type="hidden" name="crear" value="1">
            <div class="col-6 col-md-2"><input name="codigo" class="form-control form-control-sm" placeholder="Código (ej. TOR-010)" required></div>
            <div class="col-6 col-md-3"><input name="nombre" class="form-control form-control-sm" placeholder="Nombre comercial" required></div>
            <div class="col-6 col-md-2">
                <select name="categoria_id" class="form-select form-select-sm" required>
                    <?php foreach ($categorias as $c): ?><option value="<?= $c['id'] ?>"><?= $c['nombre'] ?></option><?php endforeach; ?>
                </select>
            </div>
            <div class="col-6 col-md-2"><input name="medida" class="form-control form-control-sm" placeholder="Medida (M6 x 20)" required></div>
            <div class="col-6 col-md-3"><input name="material" class="form-control form-control-sm" placeholder="Material (Acero)" required></div>
            <div class="col-6 col-md-2">
                <select name="unidad_medida" class="form-select form-select-sm">
                    <option>Unidad</option><option>Caja</option><option>Paquete</option>
                </select>
            </div>
            <div class="col-6 col-md-2"><input type="number" step="0.01" min="0" name="precio_compra" class="form-control form-control-sm" placeholder="P. Compra" required></div>
            <div class="col-6 col-md-2"><input type="number" step="0.01" min="0" name="precio_venta" class="form-control form-control-sm" placeholder="P. Venta" required></div>
            <div class="col-6 col-md-2"><input type="number" min="0" name="stock_actual" class="form-control form-control-sm" placeholder="Stock inicial" value="0" required></div>
            <div class="col-6 col-md-2"><input type="number" min="0" name="stock_minimo" class="form-control form-control-sm" placeholder="Stock mín." value="10" required></div>
            <div class="col-12 col-md-2"><button class="btn btn-success btn-sm w-100">Guardar</button></div>
        </form>
    </div>
</div>
<?php endif; ?>

<div class="table-responsive">
<table class="table table-sm table-striped table-bordered bg-white align-middle">
    <thead class="table-dark">
        <tr>
            <th>Código</th><th>Nombre</th><th>Categoría</th><th>Medida / Material</th>
            <th>Unidad</th><th>P. Compra</th><th>P. Venta</th><th>Stock</th><th>Mín.</th><th>Estado</th>
            <?php if (es_admin()): ?><th>Acción</th><?php endif; ?>
        </tr>
    </thead>
    <tbody>
    <?php foreach ($productos as $p): ?>
        <tr class="<?= $p['stock_actual'] == 0 ? 'table-danger' : ($p['stock_actual'] <= $p['stock_minimo'] ? 'table-warning' : '') ?>">
            <td class="fw-bold"><?= htmlspecialchars($p['codigo']) ?></td>
            <td><?= htmlspecialchars($p['nombre']) ?></td>
            <td><?= htmlspecialchars($p['categoria']) ?></td>
            <td><?= htmlspecialchars($p['medida']) ?> / <?= htmlspecialchars($p['material']) ?></td>
            <td><?= $p['unidad_medida'] ?></td>
            <td>$<?= number_format($p['precio_compra'], 0) ?></td>
            <td>$<?= number_format($p['precio_venta'], 0) ?></td>
            <td class="fw-bold"><?= $p['stock_actual'] ?></td>
            <td><?= $p['stock_minimo'] ?></td>
            <td><span class="badge bg-<?= $p['estado']==='activo'?'success':'secondary' ?>"><?= $p['estado'] ?></span></td>
            <?php if (es_admin()): ?>
            <td>
                <form method="POST" class="d-inline">
                    <input type="hidden" name="toggle_estado" value="1">
                    <input type="hidden" name="id" value="<?= $p['id'] ?>">
                    <input type="hidden" name="estado_actual" value="<?= $p['estado'] ?>">
                    <button class="btn btn-outline-secondary btn-sm py-0"><?= $p['estado']==='activo'?'Desactivar':'Activar' ?></button>
                </form>
            </td>
            <?php endif; ?>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body></html>
