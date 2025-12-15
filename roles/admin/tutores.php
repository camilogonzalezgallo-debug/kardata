<?php
session_start();
if (!isset($_SESSION['id']) || $_SESSION['rol'] != 'admin') {
    header("Location: ../../index.php");
    exit();
}
include "../../config/conexion.php";

$mensaje = '';
$tipo_mensaje = '';

// Crear tutor
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['crear_tutor'])) {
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
        $sql = "INSERT INTO usuarios (correo, password, rol, nombre) VALUES (?, ?, 'tutor', ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sss", $correo, $password, $nombre);
        
        if ($stmt->execute()) {
            $mensaje = "Tutor creado exitosamente";
            $tipo_mensaje = "success";
            // Redirigir para evitar reenvío del formulario
            header("Location: tutores.php?success=1");
            exit();
        } else {
            $mensaje = "Error al crear tutor: " . $conn->error;
            $tipo_mensaje = "danger";
        }
    }
}

// Asignar estudiante a tutor
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['asignar_estudiante'])) {
    $id_tutor = intval($_POST['id_tutor']);
    $id_estudiante = intval($_POST['id_estudiante']);
    
    // Verificar si ya existe la asignación
    $sql_check = "SELECT id FROM tutor_estudiante WHERE id_tutor = ? AND id_estudiante = ?";
    $stmt_check = $conn->prepare($sql_check);
    $stmt_check->bind_param("ii", $id_tutor, $id_estudiante);
    $stmt_check->execute();
    $result_check = $stmt_check->get_result();
    
    if ($result_check->num_rows > 0) {
        $mensaje = "Error: Este estudiante ya está asignado a este tutor";
        $tipo_mensaje = "warning";
    } else {
        $sql = "INSERT INTO tutor_estudiante (id_tutor, id_estudiante) VALUES (?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ii", $id_tutor, $id_estudiante);
        
        if ($stmt->execute()) {
            $mensaje = "Estudiante asignado correctamente";
            $tipo_mensaje = "success";
            // Redirigir para evitar reenvío del formulario
            header("Location: tutores.php?success=2");
            exit();
        } else {
            $mensaje = "Error al asignar estudiante: " . $conn->error;
            $tipo_mensaje = "danger";
        }
    }
}

// Mostrar mensajes de éxito desde redirección
if (isset($_GET['success'])) {
    if ($_GET['success'] == 1) {
        $mensaje = "Tutor creado exitosamente";
        $tipo_mensaje = "success";
    } elseif ($_GET['success'] == 2) {
        $mensaje = "Estudiante asignado correctamente";
        $tipo_mensaje = "success";
    }
}

// Obtener tutores con estadísticas
$sql = "SELECT u.*, 
        COUNT(DISTINCT te.id_estudiante) as total_estudiantes
        FROM usuarios u
        LEFT JOIN tutor_estudiante te ON u.id = te.id_tutor AND te.activa = 1
        WHERE u.rol = 'tutor'
        GROUP BY u.id
        ORDER BY u.fecha_registro DESC";
$result = $conn->query($sql);

// Obtener estudiantes sin tutor
$sql_estudiantes = "SELECT u.* FROM usuarios u
                    LEFT JOIN tutor_estudiante te ON u.id = te.id_estudiante AND te.activa = 1
                    WHERE u.rol = 'estudiante' AND te.id IS NULL
                    ORDER BY u.nombre";
$estudiantes_disponibles = $conn->query($sql_estudiantes);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tutores | Kardata</title>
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
            <a href="tutores.php" class="active">👨‍🏫 Tutores</a>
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
                    <h4>Total Tutores</h4>
                    <p class="number"><?php echo $result->num_rows; ?></p>
                </div>
                <div class="stat-card">
                    <h4>Estudiantes Sin Tutor</h4>
                    <p class="number" style="color: var(--warning);">
                        <?php echo $estudiantes_disponibles->num_rows; ?>
                    </p>
                </div>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 24px; margin-bottom: 24px;">
                <div class="card">
                    <h3>Registrar Nuevo Tutor</h3>
                    <form method="POST">
                        <label>Nombre Completo</label>
                        <input type="text" name="nombre" placeholder="Ej: María García López" required>
                        
                        <label>Correo Electrónico</label>
                        <input type="email" name="correo" placeholder="tutor@kardata.com" required>
                        
                        <label>Contraseña</label>
                        <input type="password" name="password" placeholder="Mínimo 8 caracteres" minlength="8" required>
                        
                        <button type="submit" name="crear_tutor" class="btn">Crear Tutor</button>
                    </form>
                </div>

                <div class="card">
                    <h3>Asignar Estudiante a Tutor</h3>
                    <form method="POST">
                        <label>Seleccionar Tutor</label>
                        <select name="id_tutor" required>
                            <option value="">-- Seleccione un tutor --</option>
                            <?php
                            $tutores = $conn->query("SELECT id, nombre FROM usuarios WHERE rol = 'tutor' ORDER BY nombre");
                            while ($tutor = $tutores->fetch_assoc()):
                            ?>
                                <option value="<?php echo $tutor['id']; ?>">
                                    <?php echo htmlspecialchars($tutor['nombre']); ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                        
                        <label>Seleccionar Estudiante</label>
                        <select name="id_estudiante" required>
                            <option value="">-- Seleccione un estudiante --</option>
                            <?php while ($est = $estudiantes_disponibles->fetch_assoc()): ?>
                                <option value="<?php echo $est['id']; ?>">
                                    <?php echo htmlspecialchars($est['nombre']); ?> - <?php echo htmlspecialchars($est['correo']); ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                        
                        <button type="submit" name="asignar_estudiante" class="btn alt">Asignar Estudiante</button>
                    </form>
                </div>
            </div>

            <div class="card">
                <h3>Lista de Tutores</h3>
                <?php if ($result->num_rows > 0): ?>
                <table class="table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Nombre</th>
                            <th>Correo</th>
                            <th>Estudiantes Asignados</th>
                            <th>Fecha Registro</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($tutor = $result->fetch_assoc()): ?>
                        <tr>
                            <td><strong>#<?php echo $tutor['id']; ?></strong></td>
                            <td><?php echo htmlspecialchars($tutor['nombre']); ?></td>
                            <td><?php echo htmlspecialchars($tutor['correo']); ?></td>
                            <td>
                                <span class="badge <?php echo $tutor['total_estudiantes'] > 0 ? 'success' : 'warning'; ?>">
                                    <?php echo $tutor['total_estudiantes']; ?> estudiantes
                                </span>
                            </td>
                            <td><?php echo date('d/m/Y', strtotime($tutor['fecha_registro'])); ?></td>
                            <td>
                                <button onclick="verEstudiantes(<?php echo $tutor['id']; ?>)" 
                                        class="btn secondary" style="padding: 6px 12px;">
                                    👥 Ver Estudiantes
                                </button>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
                <?php else: ?>
                <div style="text-align: center; padding: 40px;">
                    <p style="color: var(--gris-oscuro); font-size: 18px;">👨‍🏫 No hay tutores registrados</p>
                </div>
                <?php endif; ?>
            </div>

            <!-- Modal Ver Estudiantes -->
            <div id="modalEstudiantes" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 9999; align-items: center; justify-content: center;">
                <div class="card" style="width: 600px; max-width: 90%; margin: 0; animation: scaleIn 0.3s ease;">
                    <h3>Estudiantes Asignados</h3>
                    <div id="listaEstudiantes" style="max-height: 400px; overflow-y: auto;">
                        <div class="loading" style="margin: 40px auto;"></div>
                    </div>
                    <button onclick="cerrarModal()" class="btn secondary" style="margin-top: 20px;">Cerrar</button>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Configurar comportamiento de formularios
        document.addEventListener('DOMContentLoaded', function() {
            const forms = document.querySelectorAll('form');
            forms.forEach(form => {
                form.addEventListener('submit', function(e) {
                    const submitBtn = this.querySelector('button[type="submit"]');
                    if (submitBtn && !submitBtn.classList.contains('processing')) {
                        submitBtn.classList.add('processing');
                        submitBtn.disabled = true;
                        submitBtn.innerHTML = '<span class="loading-spinner"></span> Procesando...';
                    }
                });
            });
        });

        function verEstudiantes(idTutor) {
            const modal = document.getElementById('modalEstudiantes');
            const lista = document.getElementById('listaEstudiantes');
            modal.style.display = 'flex';
            
            // Cargar estudiantes con fetch
            fetch(`get_estudiantes.php?id_tutor=${idTutor}`)
                .then(response => response.text())
                .then(html => {
                    lista.innerHTML = html;
                })
                .catch(error => {
                    lista.innerHTML = '<p style="text-align: center; color: var(--danger);">Error al cargar estudiantes</p>';
                });
        }

        function cerrarModal() {
            document.getElementById('modalEstudiantes').style.display = 'none';
        }

        document.getElementById('modalEstudiantes').addEventListener('click', function(e) {
            if (e.target === this) cerrarModal();
        });
    </script>
    <script src="../../assets/js/main.js"></script>
</body>
</html>