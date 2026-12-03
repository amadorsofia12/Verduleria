<?php
session_start();
include("conexion.php");

if (!isset($_SESSION["id_usuario"])) {
    header("Location: index.php");
    exit;
}

$categorias = [
    "Frutas",
    "Verduras en hoja",
    "Tubérculos",
    "Lácteos",
    "Golosinas",
    "Chiles y condimentos"
];

$unidades = [
    "Kilogramos",
    "Gramos",
    "Unidades",
    "Litros"
];

$mensaje = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $accion = $_POST["accion"] ?? "";

    if ($accion === "registrar") {
        $nombre = trim($_POST["nombre"]);
        $categoria = $_POST["categoria"];
        $unidad = $_POST["unidad_medida"];
        $precio = (float)$_POST["precio"];
        $stock_actual = (float)$_POST["stock_actual"];
        $stock_minimo = (float)$_POST["stock_minimo"];

        $stmt = $conexion->prepare("INSERT INTO producto (nombre, categoria, unidad_medida, precio, stock_actual, stock_minimo, activo) VALUES (?, ?, ?, ?, ?, ?, 1)");
        $stmt->bind_param("sssddd", $nombre, $categoria, $unidad, $precio, $stock_actual, $stock_minimo);
        $stmt->execute();
        $stmt->close();
        $mensaje = "Producto registrado.";
    } elseif ($accion === "compra") {
        $id = (int)$_POST["id_producto"];
        $cantidad_entrada = (float)$_POST["cantidad_entrada"];
        if ($cantidad_entrada > 0) {
            $stmt = $conexion->prepare("UPDATE producto SET stock_actual = stock_actual + ? WHERE id_producto = ?");
            $stmt->bind_param("di", $cantidad_entrada, $id);
            $stmt->execute();
            $stmt->close();
            $mensaje = "Entrada de mercancía registrada.";
        }
    } elseif ($accion === "desactivar") {
        $id = (int)$_POST["id_producto"];
        $stmt = $conexion->prepare("UPDATE producto SET activo = 0 WHERE id_producto = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $stmt->close();
        $mensaje = "Producto dado de baja del catálogo.";
    }
}

$buscar = trim($_GET["buscar"] ?? "");
$catFiltro = $_GET["categoria"] ?? "";

$sql = "SELECT * FROM producto WHERE activo = 1";
$params = [];
$types = "";

if ($buscar !== "") {
    $sql .= " AND nombre LIKE ?";
    $params[] = "%" . $buscar . "%";
    $types .= "s";
}
if ($catFiltro !== "") {
    $sql .= " AND categoria = ?";
    $params[] = $catFiltro;
    $types .= "s";
}
$sql .= " ORDER BY nombre ASC";

$stmt = $conexion->prepare($sql);
if ($types !== "") {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$productos = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Catálogo e Inventario - Verdulería</title>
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
            <a class="nav-link active" href="productos.php">Catálogo y Compras</a>
            <a class="nav-link" href="ventas.php">Punto de Venta</a>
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
        <div class="alert alert-success"><?php echo htmlspecialchars($mensaje); ?></div>
    <?php endif; ?>

    <div class="card mb-4">
        <div class="card-header bg-white fw-bold">Registrar nuevo producto</div>
        <div class="card-body">
            <form method="POST" class="row g-3">
                <input type="hidden" name="accion" value="registrar">
                <div class="col-md-3">
                    <label class="form-label">Nombre</label>
                    <input type="text" name="nombre" class="form-control" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Categoría</label>
                    <select name="categoria" class="form-select">
                        <?php foreach ($categorias as $cat): ?>
                            <option value="<?php echo htmlspecialchars($cat); ?>"><?php echo htmlspecialchars($cat); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Unidad</label>
                    <select name="unidad_medida" class="form-select">
                        <?php foreach ($unidades as $uni): ?>
                            <option value="<?php echo htmlspecialchars($uni); ?>"><?php echo htmlspecialchars($uni); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Precio (₡)</label>
                    <input type="number" step="0.01" name="precio" class="form-control" required>
                </div>
                <div class="col-md-1">
                    <label class="form-label">Stock</label>
                    <input type="number" step="0.01" name="stock_actual" class="form-control" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Stock Mínimo</label>
                    <input type="number" step="0.01" name="stock_minimo" class="form-control" required>
                </div>
                <div class="col-12">
                    <button type="submit" class="btn btn-success">Agregar Producto</button>
                </div>
            </form>
        </div>
    </div>

    <form method="GET" class="row g-2 mb-3">
        <div class="col-md-5">
            <input type="text" name="buscar" value="<?php echo htmlspecialchars($buscar); ?>" class="form-control" placeholder="Buscar por nombre...">
        </div>
        <div class="col-md-4">
            <select name="categoria" class="form-select">
                <option value="">Todas las categorías</option>
                <?php foreach ($categorias as $cat): ?>
                    <option value="<?php echo htmlspecialchars($cat); ?>" <?php if ($catFiltro === $cat) echo "selected"; ?>>
                        <?php echo htmlspecialchars($cat); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3">
            <button type="submit" class="btn btn-primary w-100">Filtrar</button>
        </div>
    </form>

    <div class="card">
        <div class="card-body table-responsive">
            <table class="table table-bordered align-middle bg-white mb-0">
                <thead class="table-dark">
                    <tr>
                        <th>Producto</th>
                        <th>Categoría</th>
                        <th>Unidad</th>
                        <th>Precio</th>
                        <th>Stock Actual</th>
                        <th>Stock Mínimo</th>
                        <th>Entrada Compra</th>
                        <th>Baja</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($p = $productos->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($p["nombre"]); ?></td>
                        <td><?php echo htmlspecialchars($p["categoria"]); ?></td>
                        <td><?php echo htmlspecialchars($p["unidad_medida"]); ?></td>
                        <td>₡<?php echo number_format($p["precio"], 2); ?></td>
                        <td><?php echo $p["stock_actual"]; ?></td>
                        <td><?php echo $p["stock_minimo"]; ?></td>
                        <td>
                            <form method="POST" class="d-flex gap-1">
                                <input type="hidden" name="accion" value="compra">
                                <input type="hidden" name="id_producto" value="<?php echo $p["id_producto"]; ?>">
                                <input type="number" step="0.01" min="0.01" name="cantidad_entrada" class="form-control form-control-sm" style="width:85px" placeholder="+Cant" required>
                                <button class="btn btn-sm btn-outline-success">Sumar</button>
                            </form>
                        </td>
                        <td>
                            <form method="POST" class="d-inline">
                                <input type="hidden" name="accion" value="desactivar">
                                <input type="hidden" name="id_producto" value="<?php echo $p["id_producto"]; ?>">
                                <button class="btn btn-sm btn-outline-danger">Desactivar</button>
                            </form>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
</body>
</html>