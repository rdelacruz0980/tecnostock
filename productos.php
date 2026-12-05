<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}
require_once 'config/db.php';
require_once 'includes/header.php';

// Capturar búsqueda limpiando espacios
$busqueda = isset($_GET['q']) ? trim($_GET['q']) : '';

if ($busqueda !== '') {
    $termino = '%' . $busqueda . '%';
    $sql = "SELECT p.*, c.nombre AS categoria_nombre 
            FROM productos p 
            INNER JOIN categorias c ON p.id_categoria = c.id_categoria 
            WHERE p.estado = 1 
            AND (p.nombre LIKE :q1 OR p.codigo LIKE :q2 OR c.nombre LIKE :q3)
            ORDER BY p.id_producto DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':q1' => $termino,
        ':q2' => $termino,
        ':q3' => $termino
    ]);
} else {
    $sql = "SELECT p.*, c.nombre AS categoria_nombre 
            FROM productos p 
            INNER JOIN categorias c ON p.id_categoria = c.id_categoria 
            WHERE p.estado = 1 
            ORDER BY p.id_producto DESC";
    $stmt = $pdo->query($sql);
}

$productos = $stmt->fetchAll();
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="fw-bold mb-0">Catálogo de Productos</h2>
        <p class="text-muted mb-0">Gestión de inventario y existencias mínimas</p>
    </div>
    <a href="producto_form.php" class="btn btn-primary">
        <i class="bi bi-plus-circle me-1"></i> Nuevo Producto
    </a>
</div>

<!-- Buscador -->
<div class="card border-0 shadow-sm mb-4">
    <div class="card-body">
        <form method="GET" action="productos.php" class="row g-2">
            <div class="col-md-10">
                <input type="text" name="q" class="form-control" placeholder="Buscar por código, nombre o categoría..." value="<?= htmlspecialchars($busqueda) ?>">
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-secondary w-100"><i class="bi bi-search"></i> Buscar</button>
                <?php if ($busqueda !== ''): ?>
                    <a href="productos.php" class="btn btn-outline-secondary"><i class="bi bi-x-lg"></i></a>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>

<!-- Tabla de productos -->
<div class="card border-0 shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Código</th>
                        <th>Producto</th>
                        <th>Categoría</th>
                        <th>Precio</th>
                        <th>Stock Actual</th>
                        <th>Stock Mínimo</th>
                        <th>Estado Stock</th>
                        <th class="text-end">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($productos) > 0): ?>
                        <?php foreach ($productos as$p): ?>
                            <?php $esBajoStock = ($p['stock_actual'] <$p['stock_minimo']); ?>
                            <tr>
                                <td><code><?= htmlspecialchars($p['codigo']) ?></code></td>
                                <td class="fw-bold"><?= htmlspecialchars($p['nombre']) ?></td>
                                <td><span class="badge bg-secondary"><?= htmlspecialchars($p['categoria_nombre']) ?></span></td>
                                <td>$<?= number_format($p['precio'], 0, ',', '.') ?></td>
                                <td class="fw-bold"><?= $p['stock_actual'] ?></td>
                                <td><?= $p['stock_minimo'] ?></td>
                                <td>
                                    <?php if ($esBajoStock): ?>
                                        <span class="badge bg-danger"><i class="bi bi-exclamation-triangle-fill me-1"></i> Stock Bajo</span>
                                    <?php else: ?>
                                        <span class="badge bg-success">OK</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end">
                                    <a href="producto_form.php?id=<?= $p['id_producto'] ?>" class="btn btn-sm btn-outline-primary me-1" title="Editar">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <a href="desactivar_producto.php?id=<?= $p['id_producto'] ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('¿Seguro que deseas desactivar este producto?')" title="Desactivar">
                                        <i class="bi bi-trash"></i>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8" class="text-center py-4 text-muted">No se encontraron productos registrados.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>