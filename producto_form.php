<?php
session_start();
if (!isset($_SESSION['user_id'])) { header('Location: index.php'); exit; }
require_once 'config/db.php';

$id_producto  = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$es_edicion   = ($id_producto > 0);

$error = '';
$codigo = '';
$nombre = '';
$descripcion = '';
$precio = '';
$stock_actual = 0;
$stock_minimo = 5;
$id_categoria = '';

// Obtener categorías para el desplegable
$categorias = $pdo->query("SELECT * FROM categorias WHERE estado = 1")->fetchAll();

if ($es_edicion) {
    $stmt = $pdo->prepare("SELECT * FROM productos WHERE id_producto = ?");
    $stmt->execute([$id_producto]);
    $producto = $stmt->fetch();
    
    if ($producto) {
        $codigo       = $producto['codigo'];
        $nombre       = $producto['nombre'];
        $descripcion  = $producto['descripcion'];
        $precio       = $producto['precio'];
        $stock_actual = $producto['stock_actual'];
        $stock_minimo = $producto['stock_minimo'];
        $id_categoria = $producto['id_categoria'];
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $codigo       = trim($_POST['codigo']);
    $nombre       = trim($_POST['nombre']);
    $descripcion  = trim($_POST['descripcion']);
    $precio       = (float)$_POST['precio'];
    $stock_actual = (int)$_POST['stock_actual'];
    $stock_minimo = (int)$_POST['stock_minimo'];
    $id_categoria = (int)$_POST['id_categoria'];

    if (empty($codigo) || empty($nombre) || empty($id_categoria)) {
        $error = "Por favor, completa los campos obligatorios.";
    } elseif ($precio < 0 || $stock_actual < 0 || $stock_minimo < 0) {
        $error = "El precio y los stocks no pueden ser valores negativos.";
    } else {
        try {
            if ($es_edicion) {
                $stmt = $pdo->prepare("UPDATE productos SET codigo = ?, nombre = ?, descripcion = ?, precio = ?, stock_actual = ?, stock_minimo = ?, id_categoria = ? WHERE id_producto = ?");
                $stmt->execute([$codigo, $nombre, $descripcion, $precio, $stock_actual, $stock_minimo, $id_categoria, $id_producto]);
            } else {
                $stmt = $pdo->prepare("INSERT INTO productos (codigo, nombre, descripcion, precio, stock_actual, stock_minimo, id_categoria) VALUES (?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([$codigo, $nombre, $descripcion, $precio, $stock_actual, $stock_minimo, $id_categoria]);
            }
            header('Location: productos.php');
            exit;
        } catch (PDOException $e) {
            if ($e->getCode() == 23000) {
                $error = "El código de producto ya existe. Utiliza uno diferente.";
            } else {
                $error = "Error al guardar el producto: " . $e->getMessage();
            }
        }
    }
}

require_once 'includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3">
                <h4 class="mb-0 fw-bold"><?= $es_edicion ? 'Editar Producto' : 'Registrar Nuevo Producto' ?></h4>
            </div>
            <div class="card-body p-4">
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
                <?php endif; ?>

                <form method="POST" action="producto_form.php<?= $es_edicion ? '?id='.$id_producto : '' ?>">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Código *</label>
                            <input type="text" name="codigo" class="form-control" value="<?= htmlspecialchars($codigo) ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Nombre del Producto *</label>
                            <input type="text" name="nombre" class="form-control" value="<?= htmlspecialchars($nombre) ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Categoría *</label>
                            <select name="id_categoria" class="form-select" required>
                                <option value="">Seleccione una categoría</option>
                                <?php foreach ($categorias as $cat): ?>
                                    <option value="<?= $cat['id_categoria'] ?>" <?= $id_categoria == $cat['id_categoria'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($cat['nombre']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Precio ($) *</label>
                            <input type="number" step="0.01" min="0" name="precio" class="form-control" value="<?= htmlspecialchars($precio) ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Stock Actual *</label>
                            <input type="number" min="0" name="stock_actual" class="form-control" value="<?= htmlspecialchars($stock_actual) ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Stock Mínimo (Alerta) *</label>
                            <input type="number" min="0" name="stock_minimo" class="form-control" value="<?= htmlspecialchars($stock_minimo) ?>" required>
                        </div>
                        <div class="col-md-12">
                            <label class="form-label fw-bold">Descripción</label>
                            <textarea name="descripcion" class="form-control" rows="3"><?= htmlspecialchars($descripcion) ?></textarea>
                        </div>
                    </div>
                    <div class="d-flex justify-content-end gap-2 mt-4">
                        <a href="productos.php" class="btn btn-secondary">Cancelar</a>
                        <button type="submit" class="btn btn-primary">Guardar Producto</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>