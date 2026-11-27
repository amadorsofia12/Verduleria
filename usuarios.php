<?php
session_start();
include("conexion.php");

if (!isset($_SESSION["id_usuario"])) {
    header("Location: index.php");
    exit;
}
if ($_SESSION["rol"] !== "Administrador") {
    header("Location: dashboard.php");
    exit;
}

$mensaje = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $accion = $_POST["accion"] ?? "";

    if ($accion === "crear") {
        $user = trim($_POST["nombre_usuario"]);
        $pass = password_hash($_POST["password"], PASSWORD_DEFAULT);
        $rol = $_POST["rol"];
        $stmt = $conexion->prepare("INSERT INTO usuario (nombre_usuario, password, rol, activo) VALUES (?, ?, ?, 1)");
        $stmt->bind_param("sss", $user, $pass, $rol);
        $stmt->execute();
        $stmt->close();
        $mensaje = "Usuario creado correctamente.";
    } elseif ($accion === "estado") {
        $id = (int)$_POST["id_usuario"];
        $activo = (int)$_POST["activo"];
        $stmt = $conexion->prepare("UPDATE usuario SET activo = ? WHERE id_usuario = ?");
        $stmt->bind_param("ii", $activo, $id);
        $stmt->execute();
        $stmt->close();
        $mensaje = "Estado del usuario actualizado.";
    }
}

$usuarios = $conexion->query("SELECT id_usuario, nombre_usuario, rol, activo FROM usuario ORDER BY id_usuario ASC");
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Usuarios y Roles - Verdulería</title>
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
            <a class="nav-link" href="ventas.php">Punto de Venta</a>
            <a class="nav-link" href="reportes.php">Reportes PDF</a>
            <a class="nav-link active" href="usuarios.php">Usuarios</a>
        </div>
        <a href="logout.php" class="btn btn-outline-light btn-sm">Salir</a>
    </div>
</nav>

<div class="container">
    <?php if ($mensaje !== ""): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($mensaje); ?></div>
    <?php endif; ?>

    <div class="card shadow-sm mb-4">
        <div class="card-header bg-white fw-bold">Crear nuevo usuario</div>
        <div class="card-body">
            <form method="POST" class="row g-3">
                <input type="hidden" name="accion" value="crear">
                <div class="col-md-4">
                    <label class="form-label">Nombre de usuario</label>
                    <input type="text" name="nombre_usuario" class="form-control" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Contraseña</label>
                    <input type="password" name="password" class="form-control" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Rol</label>
                    <select name="rol" class="form-select">
                        <option value="Administrador">Administrador</option>
                        <option value="Encargado">Encargado</option>
                    </select>
                </div>
                <div class="col-md-2 d-flex align-items-end">
                    <button type="submit" class="btn btn-success w-100">Guardar</button>
                </div>
            </form>
        </div>
    </div>

    <div class="card shadow-sm">
        <div class="card-body table-responsive">
            <table class="table table-bordered align-middle">
                <thead class="table-dark">
                    <tr>
                        <th>Usuario</th>
                        <th>Rol</th>
                        <th>Estado</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($u = $usuarios->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($u["nombre_usuario"]); ?></td>
                        <td><?php echo htmlspecialchars($u["rol"]); ?></td>
                        <td><?php echo ((int)$u["activo"] === 1) ? "Activo" : "Inactivo"; ?></td>
                        <td>
                            <form method="POST" class="d-inline">
                                <input type="hidden" name="accion" value="estado">
                                <input type="hidden" name="id_usuario" value="<?php echo $u["id_usuario"]; ?>">
                                <input type="hidden" name="activo" value="<?php echo ((int)$u["activo"] === 1) ? 0 : 1; ?>">
                                <button class="btn btn-sm btn-warning">
                                    <?php echo ((int)$u["activo"] === 1) ? "Desactivar" : "Activar"; ?>
                                </button>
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