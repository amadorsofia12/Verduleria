<?php
session_start();
include("conexion.php");

if (!isset($_SESSION["id_usuario"])) {
    header("Location: index.php");
    exit;
}

if (!isset($_SESSION["carrito"]) || !is_array($_SESSION["carrito"])) {
    $_SESSION["carrito"] = [];
}

$mensaje = "";
$error = "";
$ultima_venta_id = 0;

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $accion = $_POST["accion"] ?? "";

    if ($accion === "agregar") {
        $id_producto = (int)($_POST["id_producto"] ?? 0);
        $cantidad = (float)($_POST["cantidad"] ?? 0);

        if ($id_producto <= 0 || $cantidad <= 0) {
            $error = "Seleccione un producto y una cantidad mayor a cero.";
        } else {
            $stmt = $conexion->prepare("SELECT id_producto, nombre, unidad_medida, precio, stock_actual FROM producto WHERE id_producto = ? AND activo = 1 LIMIT 1");
            $stmt->bind_param("i", $id_producto);
            $stmt->execute();
            $prod = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$prod) {
                $error = "El producto seleccionado no está disponible.";
            } else {
                $cantidadActualEnCarrito = (float)($_SESSION["carrito"][$id_producto]["cantidad"] ?? 0);
                $nuevaCantidadTotal = $cantidadActualEnCarrito + $cantidad;

                if ($nuevaCantidadTotal > (float)$prod["stock_actual"]) {
                    $error = "Stock insuficiente para " . $prod["nombre"] . ". Disponible: " . $prod["stock_actual"] . " " . $prod["unidad_medida"] . ".";
                } else {
                    $_SESSION["carrito"][$id_producto] = [
                        "id_producto"   => (int)$prod["id_producto"],
                        "nombre"        => $prod["nombre"],
                        "unidad_medida" => $prod["unidad_medida"],
                        "precio"        => (float)$prod["precio"],
                        "cantidad"      => round($nuevaCantidadTotal, 2)
                    ];
                    $mensaje = "Producto agregado a la factura actual.";
                }
            }
        }
    } elseif ($accion === "quitar") {
        $id_quitar = (int)($_POST["id_producto"] ?? 0);
        if (isset($_SESSION["carrito"][$id_quitar])) {
            unset($_SESSION["carrito"][$id_quitar]);
            $mensaje = "Producto eliminado de la factura actual.";
        }
    } elseif ($accion === "vaciar") {
        $_SESSION["carrito"] = [];
        $mensaje = "Se limpió la factura actual.";
    } elseif ($accion === "finalizar") {
        if (empty($_SESSION["carrito"])) {
            $error = "Agregue al menos un producto antes de generar la factura.";
        } else {
            $conexion->begin_transaction();
            try {
                $totalFactura = 0.0;
                $itemsPreparados = [];

                foreach ($_SESSION["carrito"] as $item) {
                    $idProd = (int)$item["id_producto"];
                    $cant   = (float)$item["cantidad"];

                    if ($cant <= 0) {
                        throw new Exception("Cantidad inválida en uno de los productos.");
                    }

                    $stmt = $conexion->prepare("SELECT nombre, precio, stock_actual FROM producto WHERE id_producto = ? AND activo = 1 FOR UPDATE");
                    $stmt->bind_param("i", $idProd);
                    $stmt->execute();
                    $prodBD = $stmt->get_result()->fetch_assoc();
                    $stmt->close();

                    if (!$prodBD) {
                        throw new Exception("El producto '" . $item["nombre"] . "' ya no está activo.");
                    }
                    if ((float)$prodBD["stock_actual"] < $cant) {
                        throw new Exception("Stock insuficiente para '" . $prodBD["nombre"] . "'. Disponible: " . $prodBD["stock_actual"]);
                    }

                    $precioUnit = (float)$prodBD["precio"];
                    $subtotal = round($precioUnit * $cant, 2);
                    $totalFactura = round($totalFactura + $subtotal, 2);

                    $itemsPreparados[] = [
                        "id_producto" => $idProd,
                        "cantidad"    => $cant,
                        "subtotal"    => $subtotal
                    ];
                }

                $stmtVenta = $conexion->prepare("INSERT INTO venta (total_venta) VALUES (?)");
                $stmtVenta->bind_param("d", $totalFactura);
                $stmtVenta->execute();
                $id_venta = $conexion->insert_id;
                $stmtVenta->close();

                $stmtDet = $conexion->prepare("INSERT INTO detalle_venta (id_venta, id_producto, cantidad, subtotal) VALUES (?, ?, ?, ?)");
                $stmtStock = $conexion->prepare("UPDATE producto SET stock_actual = stock_actual - ? WHERE id_producto = ?");

                foreach ($itemsPreparados as $det) {
                    $stmtDet->bind_param("iidd", $id_venta, $det["id_producto"], $det["cantidad"], $det["subtotal"]);
                    $stmtDet->execute();

                    $stmtStock->bind_param("di", $det["cantidad"], $det["id_producto"]);
                    $stmtStock->execute();
                }

                $stmtDet->close();
                $stmtStock->close();

                $conexion->commit();
                $_SESSION["carrito"] = [];
                $ultima_venta_id = $id_venta;
                $mensaje = "Factura #" . str_pad($id_venta, 6, "0", STR_PAD_LEFT) . " emitida por ₡" . number_format($totalFactura, 2) . ". Inventario actualizado.";
            } catch (Exception $e) {
                $conexion->rollback();
                $error = $e->getMessage();
            }
        }
    }
}

$listaProductos = $conexion->query("SELECT id_producto, nombre, unidad_medida, precio, stock_actual FROM producto WHERE activo = 1 AND stock_actual > 0 ORDER BY nombre ASC");

$totalActualCarrito = 0.0;
foreach ($_SESSION["carrito"] as $c) {
    $totalActualCarrito += ((float)$c["precio"] * (float)$c["cantidad"]);
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Punto de Venta - Verdulería</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(rgba(245, 245, 245, 0.85), rgba(245, 245, 245, 0.85)),
                        url('assets/fondo.jpg') no-repeat center center fixed;
            background-size: cover;
        }
        .card {
            background-color: rgba(255, 255, 255, 0.90) !important;
            backdrop-filter: blur(5px);
            border: none;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }
        .navbar { opacity: 0.98; }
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
<body>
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
    <?php if ($mensaje !== ""): ?>
        <div class="alert alert-success d-flex justify-content-between align-items-center flex-wrap gap-2">
            <span><?php echo htmlspecialchars($mensaje); ?></span>
            <?php if ($ultima_venta_id > 0): ?>
                <a href="factura.php?id=<?php echo $ultima_venta_id; ?>" class="btn btn-sm btn-primary fw-semibold">
                    Ver / Imprimir Factura
                </a>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <?php if ($error !== ""): ?>
        <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <div class="card mb-4">
        <div class="card-header bg-white fw-bold">Agregar Productos a la Factura</div>
        <div class="card-body">
            <form method="POST" class="row g-3">
                <input type="hidden" name="accion" value="agregar">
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
                    <button type="submit" class="btn btn-outline-success w-100 fw-semibold">+ Agregar a Factura</button>
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-header bg-white d-flex justify-content-between align-items-center">
            <span class="fw-bold">Detalle de la Factura en Curso</span>
            <?php if (!empty($_SESSION["carrito"])): ?>
                <form method="POST" class="m-0">
                    <input type="hidden" name="accion" value="vaciar">
                    <button type="submit" class="btn btn-sm btn-outline-danger">Vaciar lista</button>
                </form>
            <?php endif; ?>
        </div>
        <div class="card-body">
            <?php if (empty($_SESSION["carrito"])): ?>
                <p class="text-muted mb-0">Aún no has agregado productos a esta compra. Selecciona uno arriba y haz clic en <strong>+ Agregar a Factura</strong>.</p>
            <?php else: ?>
                <div class="table-responsive mb-3">
                    <table class="table table-bordered align-middle bg-white mb-0">
                        <thead class="table-dark">
                            <tr>
                                <th>Producto</th>
                                <th class="text-center">Cantidad</th>
                                <th class="text-end">Precio Unit.</th>
                                <th class="text-end">Subtotal</th>
                                <th class="text-center">Quitar</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($_SESSION["carrito"] as $item):
                                $sub = round((float)$item["precio"] * (float)$item["cantidad"], 2);
                            ?>
                            <tr>
                                <td class="fw-semibold"><?php echo htmlspecialchars($item["nombre"]); ?></td>
                                <td class="text-center"><?php echo $item["cantidad"]; ?> <?php echo htmlspecialchars($item["unidad_medida"]); ?></td>
                                <td class="text-end">₡<?php echo number_format($item["precio"], 2); ?></td>
                                <td class="text-end">₡<?php echo number_format($sub, 2); ?></td>
                                <td class="text-center">
                                    <form method="POST" class="d-inline">
                                        <input type="hidden" name="accion" value="quitar">
                                        <input type="hidden" name="id_producto" value="<?php echo $item["id_producto"]; ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger">X</button>
                                    </form>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot>
                            <tr>
                                <th colspan="3" class="text-end fs-5">TOTAL DE LA FACTURA:</th>
                                <th class="text-end fs-5 text-success">₡<?php echo number_format($totalActualCarrito, 2); ?></th>
                                <th></th>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <form method="POST" class="text-end">
                    <input type="hidden" name="accion" value="finalizar">
                    <button type="submit" class="btn btn-success btn-lg px-4">
                        Finalizar Compra y Generar Factura
                    </button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</div>
</body>
</html>