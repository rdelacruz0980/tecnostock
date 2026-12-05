<?php
session_start();
if (!isset($_SESSION['user_id'])) { header('Location: index.php'); exit; }
require_once 'config/db.php';

$mensaje = '';
$error = '';

// Procesar el registro de movimiento
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_producto = (int)$_POST['id_producto'];
    $tipo        = $_POST['tipo'];
    $cantidad    = (int)$_POST['cantidad'];
    $observacion = trim($_POST['observacion']);
    $id_usuario  = $_SESSION['user_id'];

    if ($cantidad <= 0) {
        $error = "La cantidad debe ser mayor a cero.";
    } else {
        try {
            // Iniciar transacción de base de datos
            $pdo->beginTransaction();

            // Consultar producto con bloqueo para actualización
            $stmt = $pdo->prepare("SELECT stock_actual FROM productos WHERE id_producto = ? FOR UPDATE");
            $stmt->execute([$id_producto]);
            $producto = $stmt->fetch();

            if (!$producto) {
                throw new Exception("Producto no encontrado.");
            }

            $nuevo_stock = $producto['stock_actual'];

            if ($tipo === 'entrada') {
                $nuevo_stock += $cantidad;
            } elseif ($tipo === 'salida') {
                if ($producto['stock_actual'] < $cantidad) {
                    throw new Exception("Stock insuficiente. No se puede dejar el stock bajo cero.");
                }
                $nuevo_stock -= $cantidad;
            }

            // 1. Actualizar el stock del producto
            $stmtUpdate = $pdo->prepare("UPDATE productos SET stock_actual = ? WHERE id_producto = ?");
            $stmtUpdate->execute([$nuevo_stock, $id_producto]);

            // 2. Insertar el historial de movimiento
            $stmtMov = $pdo->prepare("INSERT INTO movimientos (tipo, cantidad, observacion, id_producto, id_usuario) VALUES (?, ?, ?, ?, ?)");
            $stmtMov->execute([$tipo, $cantidad, $observacion, $id_producto, $id_usuario]);

            $pdo->commit();
            $mensaje = "Movimiento de $tipo registrado exitosamente. Nuevo stock: $nuevo_stock";
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = $e->getMessage();
        }
    }
}

// Obtener lista de productos activos para el selector
$productos = $pdo->query("SELECT id_producto, codigo, nombre, stock_actual FROM productos WHERE estado = 1 ORDER BY nombre ASC")->fetchAll();

// Obtener historial de últimos movimientos
$sqlHistorial = "SELECT m.*, p.nombre AS producto_nombre, p.codigo AS producto_codigo, u.nombre AS usuario_nombre 
                FROM movimientos m 
                INNER JOIN productos p ON m.id_producto = p.id_producto 
                INNER JOIN usuarios u ON m.id_usuario = u.id_usuario 
                ORDER BY m.fecha_hora DESC LIMIT 20";
$historial = $pdo->query($sqlHistorial)->fetchAll();

require_once 'includes/header.php';
?>

<div class="row g-4">
    <!-- Formulario de movimiento -->
    <div class="col-md-5">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3">
                <h5 class="mb-0 fw-bold"><i class="bi bi-arrow-down-up me-2"></i>Registrar Movimiento</h5>
            </div>
            <div class="card-body p-4">
                <?php if ($mensaje): ?>
                    <div class="alert alert-success py-2"><?= htmlspecialchars($mensaje) ?></div>
                <?php endif; ?>
                <?php if ($error): ?>
                    <div class="alert alert-danger py-2"><?= htmlspecialchars($error) ?></div>
                <?php endif; ?>

                <form method="POST" action="movimientos.php">
                    <div class="mb-3">
                        <label class="form-label fw-bold">Producto *</label>
                        <select name="id_producto" class="form-select" required>
                            <option value="">Seleccione un producto</option>
                            <?php foreach ($productos as $p): ?>
                                <option value="<?= $p['id_producto'] ?>">
                                    <?= htmlspecialchars($p['nombre']) ?> (Código: <?= $p['codigo'] ?> | Actual: <?= $p['stock_actual'] ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold">Tipo de Movimiento *</label>
                        <select name="tipo" class="form-select" required>
                            <option value="entrada">Entrada (+)</option>
                            <option value="salida">Salida (-)</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold">Cantidad *</label>
                        <input type="number" min="1" name="cantidad" class="form-control" placeholder="1" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold">Observación / Nota</label>
                        <textarea name="observacion" class="form-control" rows="2" placeholder="Ej: Recepción de pedido / Venta a cliente"></textarea>
                    </div>

                    <button type="submit" class="btn btn-success w-100 fw-bold">Guardar Movimiento</button>
                </form>
            </div>
        </div>
    </div>

    <!-- Historial de movimientos -->
    <div class="col-md-7">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3">
                <h5 class="mb-0 fw-bold"><i class="bi bi-clock-history me-2"></i>Historial Reciente</h5>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Fecha</th>
                                <th>Producto</th>
                                <th>Tipo</th>
                                <th>Cantidad</th>
                                <th>Usuario</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($historial) > 0): ?>
                                <?php foreach ($historial as $h): ?>
                                    <tr>
                                        <td><small class="text-muted"><?= date('d/m/Y H:i', strtotime($h['fecha_hora'])) ?></small></td>
                                        <td class="fw-bold"><?= htmlspecialchars($h['producto_nombre']) ?></td>
                                        <td>
                                            <?php if ($h['tipo'] === 'entrada'): ?>
                                                <span class="badge bg-success"><i class="bi bi-plus-circle me-1"></i> Entrada</span>
                                            <?php else: ?>
                                                <span class="badge bg-warning text-dark"><i class="bi bi-dash-circle me-1"></i> Salida</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="fw-bold"><?= $h['cantidad'] ?></td>
                                        <td><small><?= htmlspecialchars($h['usuario_nombre']) ?></small></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" class="text-center py-4 text-muted">Aún no se han registrado movimientos.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>