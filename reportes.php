<?php
session_start();
include("conexion.php");

if (!isset($_SESSION["id_usuario"])) {
    header("Location: index.php");
    exit;
}

$fechaSeleccionada = $_GET["fecha"] ?? date("Y-m-d");

if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaSeleccionada)) {
    $fechaSeleccionada = date("Y-m-d");
}

$stmtDia = $conexion->prepare("SELECT COALESCE(SUM(total_venta), 0) AS total FROM venta WHERE DATE(fecha_venta) = ?");
$stmtDia->bind_param("s", $fechaSeleccionada);
$stmtDia->execute();
$totalDia = (float)$stmtDia->get_result()->fetch_assoc()["total"];
$stmtDia->close();

$stmtSem = $conexion->prepare("SELECT COALESCE(SUM(total_venta), 0) AS total FROM venta WHERE YEARWEEK(fecha_venta, 1) = YEARWEEK(?, 1)");
$stmtSem->bind_param("s", $fechaSeleccionada);
$stmtSem->execute();
$totalSemana = (float)$stmtSem->get_result()->fetch_assoc()["total"];
$stmtSem->close();

$stmtMov = $conexion->prepare("
    SELECT v.id_venta, v.fecha_venta, p.nombre, p.unidad_medida, dv.cantidad, dv.subtotal
    FROM detalle_venta dv
    INNER JOIN venta v ON dv.id_venta = v.id_venta
    INNER JOIN producto p ON dv.id_producto = p.id_producto
    WHERE DATE(v.fecha_venta) = ?
    ORDER BY v.fecha_venta DESC, v.id_venta DESC
");
$stmtMov->bind_param("s", $fechaSeleccionada);
$stmtMov->execute();
$movimientos = $stmtMov->get_result();
$stmtMov->close();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reportes de Ventas y Consumo - Verdulería</title>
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
        @media print {
            body { background: #ffffff !important; }
            .no-print { display: none !important; }
        }
    </style>
</head>
<body>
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
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
        <div>
            <h4 class="mb-0">Reporte Diario de Ventas y Consumo</h4>
            <small class="text-muted">Fecha consultada: <?php echo htmlspecialchars(date("d/m/Y", strtotime($fechaSeleccionada))); ?></small>
        </div>
        <button onclick="window.print()" class="btn btn-primary no-print">Exportar / Imprimir PDF</button>
    </div>

    <div class="card mb-4 no-print">
        <div class="card-body">
            <form method="GET" class="row g-2 align-items-end">
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Seleccionar día</label>
                    <input type="date" name="fecha" value="<?php echo htmlspecialchars($fechaSeleccionada); ?>" class="form-control">
                </div>
                <div class="col-md-3">
                    <button type="submit" class="btn btn-success w-100">Ver reporte del día</button>
                </div>
                <div class="col-md-3">
                    <a href="reportes.php" class="btn btn-outline-secondary w-100">Limpiar / Ver Hoy</a>
                </div>
            </form>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-6">
            <div class="card">
                <div class="card-body">
                    <div class="text-muted">Ingresos del día (<?php echo htmlspecialchars(date("d/m/Y", strtotime($fechaSeleccionada))); ?>)</div>
                    <h3 class="text-success mb-0">₡<?php echo number_format($totalDia, 2); ?></h3>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card">
                <div class="card-body">
                    <div class="text-muted">Ingresos de la semana</div>
                    <h3 class="text-success mb-0">₡<?php echo number_format($totalSemana, 2); ?></h3>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-body table-responsive">
            <table class="table table-bordered align-middle bg-white mb-0">
                <thead class="table-dark">
                    <tr>
                        <th>Venta #</th>
                        <th>Fecha y Hora</th>
                        <th>Producto</th>
                        <th>Cantidad</th>
                        <th>Subtotal</th>
                        <th class="text-center no-print">Factura</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($movimientos->num_rows === 0): ?>
                        <tr>
                            <td colspan="6" class="text-center text-muted py-4">No hay ventas registradas para este día.</td>
                        </tr>
                    <?php else: ?>
                        <?php while ($m = $movimientos->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo $m["id_venta"]; ?></td>
                            <td><?php echo htmlspecialchars($m["fecha_venta"]); ?></td>
                            <td><?php echo htmlspecialchars($m["nombre"]); ?></td>
                            <td><?php echo $m["cantidad"]; ?> <?php echo htmlspecialchars($m["unidad_medida"]); ?></td>
                            <td>₡<?php echo number_format($m["subtotal"], 2); ?></td>
                            <td class="text-center no-print">
                                <a href="factura.php?id=<?php echo $m["id_venta"]; ?>" class="btn btn-sm btn-outline-primary">Ver</a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
</body>
</html>