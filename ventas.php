<?php
session_start();
include("conexion.php");

if (!isset($_SESSION["id_usuario"])) {
    header("Location: index.php");
    exit;
}

$mensaje = "";
$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $id_producto = (int)($_POST["id_producto"] ?? 0);
    $cantidad = (float)($_POST["cantidad"] ?? 0);

    if ($id_producto <= 0 || $cantidad <= 0) {
        $error = "Seleccione un producto y una cantidad mayor a cero.";
    } else {
        $conexion->begin_transaction();
        try {
            $stmt = $conexion->prepare("SELECT nombre, precio, stock_actual FROM producto WHERE id_producto = ? AND activo = 1 FOR UPDATE");
            $stmt->bind_param("i", $id_producto);
            $stmt->execute();
            $prod = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$prod) {
                throw new Exception("Producto no disponible.");
            }
            if ((float)$prod["stock_actual"] < $cantidad) {
                throw new Exception("Stock insuficiente. Disponible: " . $prod["stock_actual"]);
            }

            $subtotal = round((float)$prod["precio"] * $cantidad, 2);

            $stmtVenta = $conexion->prepare("INSERT INTO venta (total_venta) VALUES (?)");
            $stmtVenta->bind_param("d", $subtotal);
            $stmtVenta->execute();
            $id_venta = $conexion->insert_id;
            $stmtVenta->close();

            $stmtDet = $conexion->prepare("INSERT INTO detalle_venta (id_venta, id_producto, cantidad, subtotal) VALUES (?, ?, ?, ?)");
            $stmtDet->bind_param("iidd", $id_venta, $id_producto, $cantidad, $subtotal);
            $stmtDet->execute();
            $stmtDet->close();

            $stmtStock = $conexion->prepare("UPDATE producto SET stock_actual = stock_actual - ? WHERE id_producto = ?");
            $stmtStock->bind_param("di", $cantidad, $id_producto);
            $stmtStock->execute();
            $stmtStock->close();

            $conexion->commit();
            $mensaje = "Venta registrada por ₡" . number_format($subtotal, 2) . ". Inventario descontado.";
        } catch (Exception $e) {
            $conexion->rollback();
            $error = $e->getMessage();
        }
    }
}

$listaProductos = $conexion->query("SELECT id_producto, nombre, unidad_medida, precio, stock_actual FROM producto WHERE activo = 1 AND stock_actual > 0 ORDER BY nombre ASC");
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Punto de Venta - Verdulería</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .logo-barra {
            height: 70px;
            width: 70px;
            object-fit: cover;
            border-radius: 50%;
            background-color: #ffffff;
            padding: 2px;
        }
    </style>
</head>
<body class="bg-light">
<nav class="navbar navbar-expand-lg navbar-dark bg-success mb-4">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center gap-2" href="dashboard.php">
            <img src="assets/logo.jpg" alt="Logo Frutas y Verduras" class="logo-barra">
            <span>Verdulería</span>
        </a>
        <div class="navbar-nav me-auto">
            <a class="nav-link" href="dashboard.php">Inventario y Alertas</a>
            <a class="nav-link" href="productos.php">Catálogo y Compras</a>
            <a class="nav-link active" href="ventas.php">Punto de Venta</a>
            <a class="nav-link" href="reportes.php">Reportes PDF</a>
            <?php if (($_SESSION["rol"] ?? "") === "Administrador"): ?>
                <a class="nav-link" href="usuarios.php">Usuarios</a>
            <?php endif; ?>
        </div>
        <a href="logout.php" class="btn btn-outline-light btn-sm">Salir</a>
    </div>
</nav>

<div class="container">
    <div class="card shadow-sm">
        <div class="card-header bg-white fw-bold">Registrar Venta (Peso o Unidad)</div>
        <div class="card-body">
            <?php if ($mensaje !== ""): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($mensaje); ?></div>
            <?php endif; ?>
            <?php if ($error !== ""): ?>
                <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <form method="POST" class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Producto</label>
                    <select name="id_producto" class="form-select" required>
                        <option value="">-- Seleccione --</option>
                        <?php while ($p = $listaProductos->fetch_assoc()): ?>
                            <option value="<?php echo $p["id_producto"]; ?>">
                                <?php echo htmlspecialchars($p["nombre"]); ?> (₡<?php echo number_format($p["precio"], 2); ?> / <?php echo htmlspecialchars($p["unidad_medida"]); ?> — Disp: <?php echo $p["stock_actual"]; ?>)
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Cantidad (kg / g / und)</label>
                    <input type="number" step="0.01" min="0.01" name="cantidad" class="form-control" required>
                </div>
                <div class="col-md-3 d-flex align-items-end">
                    <button type="submit" class="btn btn-success w-100">Confirmar Venta</button>
                </div>
            </form>
        </div>
    </div>
</div>
</body>
</html>