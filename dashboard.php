<?php
session_start();
include("conexion.php");

if (!isset($_SESSION["id_usuario"])) {
    header("Location: index.php");
    exit;
}

$resultado =$conexion->query("SELECT * FROM producto WHERE activo = 1 ORDER BY nombre ASC");
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistema Verdulería - Inventario</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(rgba(245, 245, 245, 0.85), rgba(245, 245, 245, 0.85)),
                        url('assets/fondo.jpg') no-repeat center center fixed;
            background-size: cover;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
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
        .alerta-roja { background-color: #f8d7da !important; color: #842029 !important; font-weight: bold; }
        .alerta-amarilla { background-color: #fff3cd !important; color: #664d03 !important; font-weight: bold; }
        .estado-ok { background-color: #d1e7dd !important; color: #0f5132 !important; font-weight: 600; }
        @media print {
            body { background: #ffffff !important; }
            .no-print { display: none !important; }
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-success shadow-sm mb-4 no-print">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center gap-2" href="dashboard.php">
                <img src="assets/logo.jpg" alt="Logo Frutas y Verduras" class="logo-barra">
                <span>Sistema de Control de Inventario</span>
            </a>
            <div class="navbar-nav me-auto">
                <a class="nav-link active" href="dashboard.php">Inventario y Alertas</a>
                <a class="nav-link" href="productos.php">Catálogo y Compras</a>
                <a class="nav-link" href="ventas.php">Punto de Venta</a>
                <a class="nav-link" href="reportes.php">Reportes PDF</a>
                <?php if (($_SESSION["rol"] ?? "") === "Administrador"): ?>
                    <a class="nav-link" href="usuarios.php">Usuarios</a>
                <?php endif; ?>
            </div>
            <span class="text-white me-3 small"><?php echo htmlspecialchars($_SESSION["usuario"]); ?> (<?php echo htmlspecialchars($_SESSION["rol"]); ?>)</span>
            <a href="logout.php" class="btn btn-outline-light btn-sm">Salir</a>
        </div>
    </nav>

    <div class="container">
        <div class="card">
            <div class="card-header bg-success text-white d-flex justify-content-between align-items-center py-3">
                <h5 class="mb-0">Control de Inventario y Alertas de Stock</h5>
                <span class="badge bg-light text-dark">En tiempo real</span>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-bordered table-hover align-middle mb-0 bg-white">
                        <thead class="table-dark">
                            <tr>
                                <th>Producto</th>
                                <th>Categoría</th>
                                <th>Unidad</th>
                                <th>Precio</th>
                                <th>Stock Actual</th>
                                <th>Stock Mínimo</th>
                                <th class="text-center">Estado / Alerta</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($row =$resultado->fetch_assoc()):
                                $actual = (float)$row["stock_actual"];
                                $minimo = (float)$row["stock_minimo"];

                                if ($actual <= ($minimo * 0.5) || $actual <= 0) {$claseEstado = "alerta-roja";
                                    $textoEstado = "¡Stock Crítico / Alerta!";
                                } elseif ($actual <= $minimo) {$claseEstado = "alerta-amarilla";
                                    $textoEstado = "Stock Bajo";
                                } else {
                                    $claseEstado = "estado-ok";
                                    $textoEstado = "Óptimo";
                                }
                            ?>
                            <tr>
                                <td class="fw-semibold"><?php echo htmlspecialchars($row["nombre"]); ?></td>
                                <td><?php echo htmlspecialchars($row["categoria"]); ?></td>
                                <td><?php echo htmlspecialchars($row["unidad_medida"]); ?></td>
                                <td>₡<?php echo number_format($row["precio"], 2); ?></td>
                                <td><?php echo $row["stock_actual"]; ?></td>
                                <td><?php echo $row["stock_minimo"]; ?></td>
                                <td class="text-center <?php echo $claseEstado; ?>"><?php echo $textoEstado; ?></td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</body>
</html>