<?php
session_start();
include("conexion.php");

if (!isset($_SESSION["id_usuario"])) {
    header("Location: index.php");
    exit;
}

$id_venta = (int)($_GET["id"] ?? 0);

if ($id_venta <= 0) {
    header("Location: ventas.php");
    exit;
}

// Consultar encabezado de la venta
$stmtVenta = $conexion->prepare("SELECT id_venta, fecha_venta, total_venta FROM venta WHERE id_venta = ? LIMIT 1");
$stmtVenta->bind_param("i", $id_venta);
$stmtVenta->execute();
$venta = $stmtVenta->get_result()->fetch_assoc();
$stmtVenta->close();

if (!$venta) {
    header("Location: ventas.php");
    exit;
}

// Consultar detalle de productos de esa venta
$stmtDet = $conexion->prepare("
    SELECT p.nombre, p.unidad_medida, p.precio, dv.cantidad, dv.subtotal
    FROM detalle_venta dv
    INNER JOIN producto p ON dv.id_producto = p.id_producto
    WHERE dv.id_venta = ?
");
$stmtDet->bind_param("i", $id_venta);
$stmtDet->execute();
$detalles = $stmtDet->get_result();
$stmtDet->close();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Factura #<?php echo str_pad($venta["id_venta"], 6, "0", STR_PAD_LEFT); ?> - Verdulería</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background-color: #f4f6f9; }
        .factura-box {
            max-width: 680px;
            margin: 30px auto;
            background: #ffffff;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
        }
        .logo-factura {
            height: 85px;
            width: 85px;
            object-fit: cover;
            border-radius: 50%;
            border: 2px solid #198754;
            padding: 2px;
        }
        @media print {
            body { background-color: #ffffff; }
            .no-print { display: none !important; }
            .factura-box { box-shadow: none; margin: 0; max-width: 100%; padding: 10px; }
        }
    </style>
</head>
<body>

<div class="container">
    <div class="d-flex justify-content-center gap-2 mt-4 no-print">
        <button onclick="window.print()" class="btn btn-primary">Imprimir / Guardar PDF</button>
        <a href="ventas.php" class="btn btn-success">Nueva Venta</a>
        <a href="dashboard.php" class="btn btn-outline-secondary">Volver al Inventario</a>
    </div>

    <div class="factura-box">
        <div class="d-flex justify-content-between align-items-center border-bottom pb-3 mb-3">
            <div class="d-flex align-items-center gap-3">
                <img src="assets/logo.jpg" alt="Logo Verdulería" class="logo-factura">
                <div>
                    <h4 class="mb-0 text-success fw-bold">Frutas y Verduras De la Finca</h4>
                    <small class="text-muted">Comprobante de Venta / Factura Interna</small>
                </div>
            </div>
            <div class="text-end">
                <div class="fw-bold text-dark fs-5">Factura N.° <?php echo str_pad($venta["id_venta"], 6, "0", STR_PAD_LEFT); ?></div>
                <small class="text-muted">Fecha: <?php echo date("d/m/Y h:i A", strtotime($venta["fecha_venta"])); ?></small><br>
                <small class="text-muted">Atendido por: <?php echo htmlspecialchars($_SESSION["usuario"]); ?></small>
            </div>
        </div>

        <div class="mb-3">
            <strong>Cliente:</strong> Cliente General / Contado
        </div>

        <table class="table table-bordered align-middle">
            <thead class="table-success">
                <tr>
                    <th>Producto</th>
                    <th class="text-center">Cantidad</th>
                    <th class="text-end">Precio Unit.</th>
                    <th class="text-end">Subtotal</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($item = $detalles->fetch_assoc()): ?>
                <tr>
                    <td><?php echo htmlspecialchars($item["nombre"]); ?></td>
                    <td class="text-center"><?php echo $item["cantidad"]; ?> <?php echo htmlspecialchars($item["unidad_medida"]); ?></td>
                    <td class="text-end">₡<?php echo number_format($item["precio"], 2); ?></td>
                    <td class="text-end fw-semibold">₡<?php echo number_format($item["subtotal"], 2); ?></td>
                </tr>
                <?php endwhile; ?>
            </tbody>
            <tfoot>
                <tr>
                    <th colspan="3" class="text-end fs-5">TOTAL A PAGAR:</th>
                    <th class="text-end fs-5 text-success">₡<?php echo number_format($venta["total_venta"], 2); ?></th>
                </tr>
            </tfoot>
        </table>

        <div class="text-center text-muted small mt-4 pt-2 border-top">
            ¡Gracias por su compra! Productos frescos del campo a su mesa.
        </div>
    </div>
</div>

</body>
</html>