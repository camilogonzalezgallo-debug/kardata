<?php
session_start();
if (!isset($_SESSION['id']) || $_SESSION['rol'] != 'admin') {
    header("Location: ../../index.php");
    exit();
}
include "../../config/conexion.php";

$id = $_GET['id'] ?? 0;
$mensaje = '';
$tipo_mensaje = '';

// Obtener datos actuales de la materia
$sql = "SELECT * FROM materias WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id);
$stmt->execute();
$materia = $stmt->get_result()->fetch_assoc();

if (!$materia) {
    exit('<div class="alert danger">Materia no encontrada</div>');
}

// Procesar actualización
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['actualizar_materia'])) {
    $nombre = $_POST['nombre'];
    $codigo = $_POST['codigo'];
    $creditos = $_POST['creditos'];

    $sql = "UPDATE materias SET nombre = ?, codigo = ?, creditos = ? WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssii", $nombre, $codigo, $creditos, $id);

    if ($stmt->execute()) {
        $mensaje = "Materia actualizada exitosamente";
        $tipo_mensaje = "success";
        // Actualizar datos en pantalla
        $materia['nombre'] = $nombre;
        $materia['codigo'] = $codigo;
        $materia['creditos'] = $creditos;
    } else {
        $mensaje = "Error al actualizar materia";
        $tipo_mensaje = "danger";
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Editar Materia | Kardata</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
</head>
<body>
    <div class="header">
        <div class="logo-box">
            <div class="logo-placeholder">K</div>
            <h1>Kardata - Administrador</h1>
        </div>
        <div>
            <span style="margin-right: 16px;">Hola, Admin</span>
            <a href="../../logout.php" class="btn danger">Salir</a>
        </div>
    </div>

    <div class="container">
        <div class="sidebar">
            <a href="dashboard.php">📊 Inicio</a>
            <a href="estudiantes.php">👨‍🎓 Estudiantes</a>
            <a href="tutores.php">👨‍🏫 Tutores</a>
            <a href="materias.php" class="active">📚 Materias</a>
            <a href="cargas.php">📋 Validar Cargas</a>
        </div>

        <div class="main">
            <?php if ($mensaje): ?>
            <div class="alert <?php echo $tipo_mensaje; ?>">
                ✓ <?php echo $mensaje; ?>
            </div>
            <?php endif; ?>

            <div class="card">
                <h3>Editar Materia</h3>
                <form method="POST">
                    <label>Nombre de la Materia</label>
                    <input type="text" name="nombre" value="<?php echo htmlspecialchars($materia['nombre']); ?>" required>

                    <label>Código</label>
                    <input type="text" name="codigo" value="<?php echo htmlspecialchars($materia['codigo']); ?>" required>

                    <label>Créditos</label>
                    <input type="number" name="creditos" value="<?php echo $materia['creditos']; ?>" min="1" max="10" required>

                    <button type="submit" name="actualizar_materia" class="btn">💾 Guardar Cambios</button>
                    <a href="materias.php" class="btn secondary" style="margin-left: 8px;">↩ Volver</a>
                </form>
            </div>
        </div>
    </div>

    <script src="../../assets/js/main.js"></script>
</body>
</html>
