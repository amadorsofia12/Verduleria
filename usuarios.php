<?php
session_start();
include("conexion.php");

if (!isset($_SESSION["id_usuario"]) || ($_SESSION["rol"] ?? "") !== "Administrador") {
    header("Location: dashboard.php");
    exit;
}

$mensaje = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $accion = $_POST["accion"] ?? "";

    if ($accion === "crear") {
        $nombre = trim($_POST["nombre_usuario"]);
        $password = password_hash($_POST["password"], PASSWORD_DEFAULT);
        $rol = $_POST["rol"];

        $stmt = $conexion->prepare("INSERT INTO usuario (nombre_usuario, password, rol, activo) VALUES (?, ?, ?, 1)");
        $stmt->bind_param("sss", $nombre, $password, $rol);
        $stmt->execute();
        $stmt->close();
        $mensaje = "Usuario creado.";
    } elseif ($accion === "estado") {
        $id = (int)$_POST["id_usuario"];
        $nuevo_estado = (int)$_POST["activo"];
        $stmt = $conexion->prepare("UPDATE usuario SET activo = ? WHERE id_usuario = ?");
        $stmt->bind_param("ii", $nuevo_estado, $id);
        $stmt->execute();
        $stmt->close();
        $mensaje = "Estado de usuario actualizado.";
    }
}

$usuarios = $conexion->query("SELECT id_usuario, nombre_usuario, rol, activo FROM usuario ORDER BY id_usuario ASC");
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Usuarios - Verdulería</title>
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

    <div class="card mb-4">
        <div class="card-header bg-white fw-bold">Registrar nuevo usuario</div>
        <div class="card-body">
            <form method="POST" class="row g-3">
                <input type="hidden" name="accion" value="crear">
                <div class="col-md-4">
                    <label class="form-label">Usuario</label>
                    <input type="text" name="nombre_usuario" class="form-control" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Contraseña</label>
                    <input type="password" name="password" class="form-control" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Rol</label>
                    <select name="rol" class="form-select">
                        <option value="Cajero">Cajero</option>
                        <option value="Administrador">Administrador</option>
                    </select>
                </div>
                <div class="col-md-2 d-flex align-items-end">
                    <button type="submit" class="btn btn-success w-100">Crear</button>
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-body table-responsive">
            <table class="table table-bordered align-middle bg-white mb-0">
                <thead class="table-dark">
                    <tr>
                        <th>ID</th>
                        <th>Usuario</th>
                        <th>Rol</th>
                        <th>Estado</th>
                        <th>Acción</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($u = $usuarios->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo $u["id_usuario"]; ?></td>
                        <td><?php echo htmlspecialchars($u["nombre_usuario"]); ?></td>
                        <td><?php echo htmlspecialchars($u["rol"]); ?></td>
                        <td><?php echo $u["activo"] ? "Activo" : "Inactivo"; ?></td>
                        <td>
                            <form method="POST" class="d-inline">
                                <input type="hidden" name="accion" value="estado">
                                <input type="hidden" name="id_usuario" value="<?php echo $u["id_usuario"]; ?>">
                                <input type="hidden" name="activo" value="<?php echo $u["activo"] ? 0 : 1; ?>">
                                <button class="btn btn-sm btn-outline-secondary">
                                    <?php echo $u["activo"] ? "Desactivar" : "Activar"; ?>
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