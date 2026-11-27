<?php
session_start();
include("conexion.php");

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $nombre_usuario = trim($_POST["nombre_usuario"] ?? "");
    $password =$_POST["password"] ?? "";

    $stmt =$conexion->prepare("SELECT id_usuario, nombre_usuario, password, rol, activo FROM usuario WHERE nombre_usuario = ? LIMIT 1");
    $stmt->bind_param("s", $nombre_usuario);$stmt->execute();
    $res =$stmt->get_result();

    if ($fila =$res->fetch_assoc()) {
        if ((int)$fila["activo"] !== 1) {
            $error = "Este usuario está desactivado.";
        } elseif (password_verify($password,$fila["password"]) || $password ===$fila["password"]) {
            $_SESSION["id_usuario"] = $fila["id_usuario"];
            $_SESSION["usuario"] = $fila["nombre_usuario"];
            $_SESSION["rol"] = $fila["rol"];
            header("Location: dashboard.php");
            exit;
        } else {
            $error = "Contraseña incorrecta.";
        }
    } else {
        $error = "Usuario no encontrado.";
    }
    $stmt->close();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar Sesión - Verdulería</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .logo-login {
            height: 95px;
            width: 95px;
            object-fit: cover;
            border-radius: 50%;
            background-color: #ffffff;
            padding: 3px;
        }
    </style>
</head>
<body class="bg-light d-flex align-items-center min-vh-100">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-4">
                <div class="card shadow-sm border-0">
                    <div class="card-header bg-success text-white text-center py-3">
                        <img src="assets/logo.jpg" alt="Logo Frutas y Verduras" class="logo-login mb-2">
                        <h5 class="mb-0">Sistema Verdulería</h5>
                        <small>Control de Inventario y Ventas</small>
                    </div>
                    <div class="card-body p-4">
                        <?php if ($error !== ""): ?>
                            <div class="alert alert-danger py-2"><?php echo htmlspecialchars($error); ?></div>
                        <?php endif; ?>
                        <form method="POST">
                            <div class="mb-3">
                                <label class="form-label">Usuario</label>
                                <input type="text" name="nombre_usuario" class="form-control" required autofocus>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Contraseña</label>
                                <input type="password" name="password" class="form-control" required>
                            </div>
                            <button type="submit" class="btn btn-success w-100">Ingresar</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>