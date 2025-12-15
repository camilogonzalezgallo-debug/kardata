<?php
session_start();
if (!isset($_SESSION['id']) || $_SESSION['rol'] != 'admin') {
    header("Location: ../../index.php");
    exit();
}
include "../../config/conexion.php";

$mensaje = '';
$tipo_mensaje = '';

// Crear estudiante
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['crear_estudiante'])) {
    $correo = trim($_POST['correo']);
    $nombre = trim($_POST['nombre']);
    $password = password_hash(trim($_POST['password']), PASSWORD_DEFAULT);
    
    // Verificar si el correo ya existe
    $sql_check = "SELECT id FROM usuarios WHERE correo = ?";
    $stmt_check = $conn->prepare($sql_check);
    $stmt_check->bind_param("s", $correo);
    $stmt_check->execute();
    $result_check = $stmt_check->get_result();
    
    if ($result_check->num_rows > 0) {
        $mensaje = "Error: El correo electrónico ya está registrado";
        $tipo_mensaje = "danger";
    } else {
        $sql = "INSERT INTO usuarios (correo, password, rol, nombre) VALUES (?, ?, 'estudiante', ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sss", $correo, $password, $nombre);
        
        if ($stmt->execute()) {
            $mensaje = "Estudiante creado exitosamente";
            $tipo_mensaje = "success";
            // Redirigir para evitar reenvío del formulario
            header("Location: estudiantes.php?success=1");
            exit();
        } else {
            $mensaje = "Error al crear estudiante: " . $conn->error;
            $tipo_mensaje = "danger";
        }
    }
}

// Eliminar estudiante
if (isset($_GET['eliminar'])) {
    $id = intval($_GET['eliminar']);
    $sql = "DELETE FROM usuarios WHERE id = ? AND rol = 'estudiante'";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id);
    
    if ($stmt->execute()) {
        header("Location: estudiantes.php?success=3");
        exit();
    } else {
        $mensaje = "Error al eliminar estudiante";
        $tipo_mensaje = "danger";
    }
}

// Actualizar estudiante
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['actualizar_estudiante'])) {
    $id = intval($_POST['id']);
    $nombre = trim($_POST['nombre']);
    $correo = trim($_POST['correo']);
    
    $sql = "UPDATE usuarios SET nombre = ?, correo = ? WHERE id = ? AND rol = 'estudiante'";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssi", $nombre, $correo, $id);
    
    if ($stmt->execute()) {
        header("Location: estudiantes.php?success=2");
        exit();
    } else {
        $mensaje = "Error al actualizar estudiante: " . $conn->error;
        $tipo_mensaje = "danger";
    }
}

// Mostrar mensajes de éxito desde redirección
if (isset($_GET['success'])) {
    if ($_GET['success'] == 1) {
        $mensaje = "Estudiante creado exitosamente";
        $tipo_mensaje = "success";
    } elseif ($_GET['success'] == 2) {
        $mensaje = "Estudiante actualizado exitosamente";
        $tipo_mensaje = "success";
    } elseif ($_GET['success'] == 3) {
        $mensaje = "Estudiante eliminado exitosamente";
        $tipo_mensaje = "success";
    }
}

// Obtener estudiantes con estadísticas
$sql = "SELECT u.*, 
        COUNT(DISTINCT ca.id) as total_materias,
        SUM(CASE WHEN ca.estado = 'Aprobado' THEN m.creditos ELSE 0 END) as creditos_aprobados,
        AVG(CASE WHEN ca.estado = 'Aprobado' THEN ca.calificacion ELSE NULL END) as promedio
        FROM usuarios u
        LEFT JOIN cargas_academicas ca ON u.id = ca.id_estudiante
        LEFT JOIN materias m ON ca.id_materia = m.id
        WHERE u.rol = 'estudiante'
        GROUP BY u.id
        ORDER BY u.fecha_registro DESC";
$result = $conn->query($sql);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Estudiantes | Kardata</title>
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
            <a href="estudiantes.php" class="active">👨‍🎓 Estudiantes</a>
            <a href="tutores.php">👨‍🏫 Tutores</a>
            <a href="materias.php">📚 Materias</a>
            <a href="cargas.php">📋 Validar Cargas</a>
        </div>

        <div class="main">
            <?php if ($mensaje): ?>
            <div class="alert <?php echo $tipo_mensaje; ?>">
                <?php echo $tipo_mensaje === 'success' ? '✓' : '✕'; ?> <?php echo $mensaje; ?>
            </div>
            <?php endif; ?>

            <div class="stats-grid">
                <div class="stat-card">
                    <h4>Total Estudiantes</h4>
                    <p class="number"><?php echo $result->num_rows; ?></p>
                </div>
                <div class="stat-card">
                    <h4>Activos</h4>
                    <p class="number" style="color: var(--success);"><?php echo $result->num_rows; ?></p>
                </div>
                <div class="stat-card">
                    <h4>Nuevo Registro</h4>
                    <p class="number" style="color: var(--azul);">
                        <button onclick="document.getElementById('formNuevo').scrollIntoView({behavior: 'smooth'})" 
                                class="btn" style="margin-top: 10px; font-size: 14px;">
                            ➕ Agregar
                        </button>
                    </p>
                </div>
            </div>

            <div class="card" id="formNuevo">
                <h3>Registrar Nuevo Estudiante</h3>
                <form method="POST" id="formCrear">
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
                        <div>
                            <label>Nombre Completo</label>
                            <input type="text" name="nombre" placeholder="Ej: Juan Pérez García" required>
                        </div>
                        <div>
                            <label>Correo Electrónico</label>
                            <input type="email" name="correo" placeholder="ejemplo@upenjam.edu.mx" required>
                        </div>
                    </div>
                    <label>Contraseña</label>
                    <input type="password" name="password" placeholder="Mínimo 8 caracteres" minlength="8" required>
                    
                    <button type="submit" name="crear_estudiante" class="btn">Crear Estudiante</button>
                </form>
            </div>

            <div class="card">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                    <h3 style="margin: 0;">Lista de Estudiantes</h3>
                    <input type="text" id="searchInput" placeholder="🔍 Buscar estudiante..." 
                           style="width: 300px; margin: 0;" onkeyup="filterTable('searchInput', 'tableEstudiantes')">
                </div>
                
                <?php if ($result->num_rows > 0): ?>
                <table class="table" id="tableEstudiantes">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Nombre</th>
                            <th>Correo</th>
                            <th>Materias</th>
                            <th>Créditos</th>
                            <th>Promedio</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($estudiante = $result->fetch_assoc()): ?>
                        <tr>
                            <td><strong>#<?php echo $estudiante['id']; ?></strong></td>
                            <td><?php echo htmlspecialchars($estudiante['nombre']); ?></td>
                            <td><?php echo htmlspecialchars($estudiante['correo']); ?></td>
                            <td>
                                <span class="badge <?php echo $estudiante['total_materias'] > 0 ? 'success' : 'warning'; ?>">
                                    <?php echo $estudiante['total_materias']; ?> materias
                                </span>
                            </td>
                            <td><?php echo $estudiante['creditos_aprobados'] ?: 0; ?></td>
                            <td>
                                <?php if ($estudiante['promedio']): ?>
                                    <strong style="color: var(--success);">
                                        <?php echo number_format($estudiante['promedio'], 1); ?>
                                    </strong>
                                <?php else: ?>
                                    <span style="color: var(--gris-oscuro);">N/A</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <button onclick="editarEstudiante(<?php echo $estudiante['id']; ?>, '<?php echo htmlspecialchars($estudiante['nombre']); ?>', '<?php echo htmlspecialchars($estudiante['correo']); ?>')" 
                                        class="btn secondary" style="padding: 6px 12px; margin-right: 6px;">
                                    ✏️ Editar
                                </button>
                                <button onclick="if(confirm('¿Eliminar estudiante?')) window.location.href='?eliminar=<?php echo $estudiante['id']; ?>'" 
                                        class="btn danger" style="padding: 6px 12px;">
                                    🗑️ Eliminar
                                </button>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
                <?php else: ?>
                <div style="text-align: center; padding: 40px;">
                    <p style="color: var(--gris-oscuro); font-size: 18px;">👨‍🎓 No hay estudiantes registrados</p>
                </div>
                <?php endif; ?>
            </div>

            <!-- Modal Editar -->
            <div id="modalEditar" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 9999; align-items: center; justify-content: center;">
                <div class="card" style="width: 500px; max-width: 90%; margin: 0; animation: scaleIn 0.3s ease;">
                    <h3>Editar Estudiante</h3>
                    <form method="POST">
                        <input type="hidden" name="id" id="editId">
                        <label>Nombre Completo</label>
                        <input type="text" name="nombre" id="editNombre" required>
                        <label>Correo Electrónico</label>
                        <input type="email" name="correo" id="editCorreo" required>
                        <div style="display: flex; gap: 12px;">
                            <button type="submit" name="actualizar_estudiante" class="btn">Guardar Cambios</button>
                            <button type="button" onclick="cerrarModal()" class="btn secondary">Cancelar</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Deshabilitar el comportamiento de loading automático para estos formularios
        document.addEventListener('DOMContentLoaded', function() {
            // Permitir que los formularios se envíen normalmente
            const forms = document.querySelectorAll('form');
            forms.forEach(form => {
                form.addEventListener('submit', function(e) {
                    const submitBtn = this.querySelector('button[type="submit"]');
                    if (submitBtn && !submitBtn.classList.contains('processing')) {
                        submitBtn.classList.add('processing');
                        submitBtn.disabled = true;
                        submitBtn.innerHTML = '<span class="loading-spinner"></span> Procesando...';
                        // El formulario se enviará normalmente
                    }
                });
            });
        });

        function editarEstudiante(id, nombre, correo) {
            document.getElementById('editId').value = id;
            document.getElementById('editNombre').value = nombre;
            document.getElementById('editCorreo').value = correo;
            document.getElementById('modalEditar').style.display = 'flex';
        }

        function cerrarModal() {
            document.getElementById('modalEditar').style.display = 'none';
        }

        // Cerrar modal al hacer clic fuera
        document.getElementById('modalEditar').addEventListener('click', function(e) {
            if (e.target === this) cerrarModal();
        });
    </script>
    <script src="../../assets/js/main.js"></script>
</body>
</html>