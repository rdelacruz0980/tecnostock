<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}
require_once 'config/db.php';
require_once 'includes/header.php';

// Consultas para resumen de métricas
$totalProductos = $pdo->query("SELECT COUNT(*) FROM productos WHERE estado = 1")->fetchColumn();
$bajoStock      = $pdo->query("SELECT COUNT(*) FROM productos WHERE stock_actual < stock_minimo AND estado = 1")->fetchColumn();
$totalMov       = $pdo->query("SELECT COUNT(*) FROM movimientos")->fetchColumn();
?>

<div class="row mb-4">
    <div class="col-md-12">
        <h2 class="fw-bold">Bienvenido, <?= htmlspecialchars($_SESSION['user_name']) ?> 👋</h2>
        <p class="text-muted">Panel de control general de existencias e inventario.</p>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-md-4">
        <div class="card border-0 bg-primary text-white shadow-sm p-3">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h6 class="text-uppercase mb-1">Productos Activos</h6>
                    <h2 class="display-6 fw-bold mb-0"><?= $totalProductos ?></h2>
                </div>
                <i class="bi bi-box-seam display-4"></i>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border-0 bg-warning text-dark shadow-sm p-3">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h6 class="text-uppercase mb-1">Stock Bajo Alerta</h6>
                    <h2 class="display-6 fw-bold mb-0"><?= $bajoStock ?></h2>
                </div>
                <i class="bi bi-exclamation-triangle display-4"></i>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border-0 bg-info text-white shadow-sm p-3">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h6 class="text-uppercase mb-1">Movimientos Realizados</h6>
                    <h2 class="display-6 fw-bold mb-0"><?= $totalMov ?></h2>
                </div>
                <i class="bi bi-arrow-left-right display-4"></i>
            </div>
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm p-4">
    <h5 class="fw-bold mb-3">Acciones Rápidas</h5>
    <div class="d-flex gap-2">
        <a href="productos.php" class="btn btn-outline-primary"><i class="bi bi-list-ul me-1"></i> Ver Productos</a>
        <a href="movimientos.php" class="btn btn-outline-success"><i class="bi bi-plus-minus me-1"></i> Registrar Entrada / Salida</a>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>