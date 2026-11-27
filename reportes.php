<?php
session_start();
include("conexion.php");

if (!isset($_SESSION["id_usuario"])) {
    header("Location: index.php");
    exit;
}

$totalDiario = $conexion->query("SELECT COALESCE(SUM(total_venta), 0) AS total FROM venta WHERE DATE(fecha_venta) = CURDATE()")->fetch_assoc()["total"];
$totalSemanal = $conexion->query("SELECT COALESCE(SUM(total_venta), 0) AS total FROM venta WHERE YEARWEEK(fecha_venta, 1) = YEARWEEK(CURDATE(), 1)")->fetch_assoc()["total"];

$movimientos = $conexion->query("
    SELECT v.id_venta, v.fecha_venta, p.nombre, p.unidad_medida, dv.cantidad, dv.subtotal
    FROM detalle_venta dv
    INNER JOIN venta v ON dv.id_venta = v.id_venta
    INNER JOIN producto p ON dv.id_producto = p.id_producto
    ORDER BY v.fecha_venta DESC
");
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reportes de Ventas y Consumo - Verdulería</title>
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
        @media print { .no-print { display: none !important; } }
    </style>
</head>
<body class="bg-light">
<nav class="navbar navbar-expand-lg navbar-dark bg-success mb-4 no-print">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center gap-2" href="dashboard.php">
            <img src="assets/logo.jpg" alt="Logo Frutas y Verduras" class="logo-barra">
            <span>Verdulería</span>
        </a>
        <div class="navbar-nav me-auto">
            <a class="nav-link" href="dashboard.php">Inventario y Alertas</a>
            <a class="nav-link" href="productos.php">Catálogo y Compras</a>
            <a class="nav-link" href="ventas.php">Punto de Venta</a>
            <a class="nav-link active" href="reportes.php">Reportes PDF</a>
            <?php if (($_SESSION["rol"] ?? "") === "Administrador"): ?>
                <a class="nav-link" href="usuarios.php">Usuarios</a>
            <?php endif; ?>
        </div>
        <a href="logout.php" class="btn btn-outline-light btn-sm">Salir</a>
    </div>
</nav>

<div class="container">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4 class="mb-0">Reporte de Ventas y Consumo</h4>
        <button onclick="window.print()" class="btn btn-primary no-print">Exportar / Imprimir PDF</button>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-6">
            <div class="card shadow-sm">
                <div class="card-body">
                    <div class="text-muted">Ingresos del día</div>
                    <h3 class="text-success mb-0">₡<?php echo number_format($totalDiario, 2); ?></h3>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card shadow-sm">
                <div class="card-body">
                    <div class="text-muted">Ingresos de la semana</div>
                    <h3 class="text-success mb-0">₡<?php echo number_format($totalSemanal, 2); ?></h3>
                </div>
            </div>
        </div>
    </div>

    <div class="card shadow-sm">
        <div class="card-body table-responsive">
            <table class="table table-bordered align-middle">
                <thead class="table-dark">
                    <tr>
                        <th>Venta #</th>
                        <th>Fecha y Hora</th>
                        <th>Producto</th>
                        <th>Cantidad</th>
                        <th>Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($m = $movimientos->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo $m["id_venta"]; ?></td>
                        <td><?php echo htmlspecialchars($m["fecha_venta"]); ?></td>
                        <td><?php echo htmlspecialchars($m["nombre"]); ?></td>
                        <td><?php echo $m["cantidad"]; ?> <?php echo htmlspecialchars($m["unidad_medida"]); ?></td>
                        <td>₡<?php echo number_format($m["subtotal"], 2); ?></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
</body>
</html>