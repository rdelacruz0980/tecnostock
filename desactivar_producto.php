<?php
session_start();
if (!isset($_SESSION['user_id'])) { header('Location: index.php'); exit; }
require_once 'config/db.php';

if (isset($_GET['id'])) {
    $id_producto = (int)$_GET['id'];
    
    // Cambiamos el estado a 0 (desactivado)
    $stmt = $pdo->prepare("UPDATE productos SET estado = 0 WHERE id_producto = ?");
    $stmt->execute([$id_producto]);
}

header('Location: productos.php');
exit;