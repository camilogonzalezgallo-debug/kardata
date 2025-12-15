<?php
session_start();
if (!isset($_SESSION['id']) || $_SESSION['rol'] != 'admin') {
    header("Location: ../../index.php");
    exit();
}
include "../../config/conexion.php";

// Procesar formulario de nueva materia
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['crear_materia'])) {
    $nombre = $_POST['nombre'];
    $codigo = $_POST['codigo'];
    $creditos = $_POST['creditos'];
    
    $sql = "INSERT INTO materias (nombre, codigo, creditos) VALUES (?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssi", $nombre, $codigo, $creditos);
    
    if ($stmt->execute()) {
        $mensaje = "Materia creada exitosamente";
        $tipo_mensaje = "success";
    } else {
        $mensaje = "Error al crear materia";
        $tipo_mensaje = "danger";
    }
}

// Obtener todas las materias
$sql = "SELECT * FROM materias ORDER BY nombre";
$result = $conn->query($sql);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Materias | Kardata</title>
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
            <?php if (isset($mensaje)): ?>
            <div class="alert <?php echo $tipo_mensaje; ?>">
                ✓ <?php echo $mensaje; ?>
            </div>
            <?php endif; ?>

            <div class="card">
                <h3>Registrar Nueva Materia</h3>
                <form method="POST">
                    <label>Nombre de la Materia</label>
                    <input type="text" name="nombre" placeholder="Ej: Cálculo Diferencial" required>
                    
                    <label>Código</label>
                    <input type="text" name="codigo" placeholder="Ej: MAT101" required>
                    
                    <label>Créditos</label>
                    <input type="number" name="creditos" placeholder="Ej: 4" min="1" max="10" required>
                    
                    <button type="submit" name="crear_materia" class="btn">Crear Materia</button>
                </form>
            </div>

            <div class="card">
                <h3>Lista de Materias</h3>
                <?php if ($result->num_rows > 0): ?>
                <table class="table">
                    <thead>
                        <tr>
                            <th>Código</th>
                            <th>Nombre</th>
                            <th>Créditos</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($materia = $result->fetch_assoc()): ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($materia['codigo']); ?></strong></td>
                            <td><?php echo htmlspecialchars($materia['nombre']); ?></td>
                            <td><span class="badge success"><?php echo $materia['creditos']; ?> créditos</span></td>
                            <td>
                              <a href="editar_materia.php?id=<?php echo $materia['id']; ?>" class="btn secondary" style="padding: 6px 12px;">
    Editar
</a>

                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
                <?php else: ?>
                <p style="text-align: center; color: var(--gris-oscuro);">No hay materias registradas</p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="../../assets/js/main.js"></script>
</body>
</html>