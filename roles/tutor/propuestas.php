<?php
session_start();
if (!isset($_SESSION['id']) || $_SESSION['rol'] != 'tutor') {
    header("Location: ../../index.php");
    exit();
}
include "../../config/conexion.php";

$id_tutor = $_SESSION['id'];
$mensaje = '';
$tipo_mensaje = '';

// Crear propuesta
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['crear_propuesta'])) {
    $id_estudiante = $_POST['id_estudiante'];
    $tipo = $_POST['tipo'];
    $id_materia = $_POST['id_materia'];
    $justificacion = $_POST['justificacion'];
    
    $sql = "INSERT INTO propuestas_cambio (id_tutor, id_estudiante, tipo, id_materia, justificacion, estado) 
            VALUES (?, ?, ?, ?, ?, 'pendiente')";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("iisis", $id_tutor, $id_estudiante, $tipo, $id_materia, $justificacion);
    
    if ($stmt->execute()) {
        $mensaje = "Propuesta enviada correctamente. Esperando aprobación del administrador.";
        $tipo_mensaje = "success";
    } else {
        $mensaje = "Error al enviar la propuesta";
        $tipo_mensaje = "danger";
    }
}

// Obtener estudiantes del tutor
$sql_estudiantes = "SELECT u.* FROM usuarios u
                    JOIN tutor_estudiante te ON u.id = te.id_estudiante
                    WHERE te.id_tutor = ? AND te.activa = 1
                    ORDER BY u.nombre";
$stmt = $conn->prepare($sql_estudiantes);
$stmt->bind_param("i", $id_tutor);
$stmt->execute();
$mis_estudiantes = $stmt->get_result();

// Obtener todas las materias
$sql_materias = "SELECT * FROM materias WHERE activa = 1 ORDER BY nombre";
$materias = $conn->query($sql_materias);

// Obtener propuestas del tutor
$sql_propuestas = "SELECT pc.*, 
                   e.nombre as estudiante_nombre,
                   m.nombre as materia_nombre,
                   m.codigo as materia_codigo
                   FROM propuestas_cambio pc
                   JOIN usuarios e ON pc.id_estudiante = e.id
                   JOIN materias m ON pc.id_materia = m.id
                   WHERE pc.id_tutor = ?
                   ORDER BY pc.fecha_propuesta DESC";
$stmt = $conn->prepare($sql_propuestas);
$stmt->bind_param("i", $id_tutor);
$stmt->execute();
$mis_propuestas = $stmt->get_result();

// Contar propuestas por estado
$sql_count = "SELECT 
              SUM(CASE WHEN estado = 'pendiente' THEN 1 ELSE 0 END) as pendientes,
              SUM(CASE WHEN estado = 'aprobada' THEN 1 ELSE 0 END) as aprobadas,
              SUM(CASE WHEN estado = 'rechazada' THEN 1 ELSE 0 END) as rechazadas
              FROM propuestas_cambio
              WHERE id_tutor = ?";
$stmt = $conn->prepare($sql_count);
$stmt->bind_param("i", $id_tutor);
$stmt->execute();
$stats = $stmt->get_result()->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Propuestas de Cambio | Kardata</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
</head>
<body>
    <div class="header">
        <div class="logo-box">
            <div class="logo-placeholder">K</div>
            <h1>Kardata - Tutor</h1>
        </div>
        <div>
            <span style="margin-right: 16px;">Hola, Tutor</span>
            <a href="../../logout.php" class="btn danger">Salir</a>
        </div>
    </div>

    <div class="container">
        <div class="sidebar">
            <a href="dashboard.php">📊 Inicio</a>
            <a href="propuestas.php" class="active">📋 Propuestas de Cambio</a>
            <a href="#">👨‍🎓 Mis Estudiantes</a>
        </div>

        <div class="main">
            <?php if ($mensaje): ?>
            <div class="alert <?php echo $tipo_mensaje; ?>">
                <?php echo $tipo_mensaje === 'success' ? '✓' : '✕'; ?> <?php echo $mensaje; ?>
            </div>
            <?php endif; ?>

            <div class="stats-grid">
                <div class="stat-card">
                    <h4>Pendientes</h4>
                    <p class="number" style="color: var(--warning);">
                        <?php echo $stats['pendientes'] ?: 0; ?>
                    </p>
                </div>
                <div class="stat-card">
                    <h4>Aprobadas</h4>
                    <p class="number" style="color: var(--success);">
                        <?php echo $stats['aprobadas'] ?: 0; ?>
                    </p>
                </div>
                <div class="stat-card">
                    <h4>Rechazadas</h4>
                    <p class="number" style="color: var(--danger);">
                        <?php echo $stats['rechazadas'] ?: 0; ?>
                    </p>
                </div>
                <div class="stat-card">
                    <h4>Mis Estudiantes</h4>
                    <p class="number" style="color: var(--azul);">
                        <?php echo $mis_estudiantes->num_rows; ?>
                    </p>
                </div>
            </div>

            <div class="card">
                <h3>Enviar Nueva Propuesta de Cambio</h3>
                <form method="POST">
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
                        <div>
                            <label>Seleccionar Estudiante</label>
                            <select name="id_estudiante" required onchange="cargarCargaActual(this.value)">
                                <option value="">-- Seleccione un estudiante --</option>
                                <?php 
                                $mis_estudiantes->data_seek(0);
                                while ($est = $mis_estudiantes->fetch_assoc()): 
                                ?>
                                    <option value="<?php echo $est['id']; ?>">
                                        <?php echo htmlspecialchars($est['nombre']); ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div>
                            <label>Tipo de Cambio</label>
                            <select name="tipo" required>
                                <option value="">-- Seleccione tipo --</option>
                                <option value="agregar">➕ Agregar Materia</option>
                                <option value="eliminar">➖ Eliminar Materia</option>
                                <option value="modificar">✏️ Modificar Materia</option>
                            </select>
                        </div>
                    </div>

                    <label>Seleccionar Materia</label>
                    <select name="id_materia" required>
                        <option value="">-- Seleccione una materia --</option>
                        <?php while ($mat = $materias->fetch_assoc()): ?>
                            <option value="<?php echo $mat['id']; ?>">
                                <?php echo htmlspecialchars($mat['codigo']); ?> - 
                                <?php echo htmlspecialchars($mat['nombre']); ?> 
                                (<?php echo $mat['creditos']; ?> créditos)
                            </option>
                        <?php endwhile; ?>
                    </select>

                    <label>Justificación (Obligatoria)</label>
                    <textarea name="justificacion" rows="4" 
                              placeholder="Explique detalladamente la razón de esta propuesta..." 
                              required></textarea>

                    <button type="submit" name="crear_propuesta" class="btn">
                        📨 Enviar Propuesta
                    </button>
                </form>
            </div>

            <div class="card">
                <h3>Historial de Propuestas</h3>
                <?php if ($mis_propuestas->num_rows > 0): ?>
                <div style="max-height: 600px; overflow-y: auto;">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Fecha</th>
                                <th>Estudiante</th>
                                <th>Tipo</th>
                                <th>Materia</th>
                                <th>Estado</th>
                                <th>Detalles</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($prop = $mis_propuestas->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo date('d/m/Y H:i', strtotime($prop['fecha_propuesta'])); ?></td>
                                <td><?php echo htmlspecialchars($prop['estudiante_nombre']); ?></td>
                                <td>
                                    <?php
                                    $tipo_badge = 'success';
                                    $tipo_icono = '➕';
                                    if ($prop['tipo'] == 'eliminar') {
                                        $tipo_badge = 'danger';
                                        $tipo_icono = '➖';
                                    } elseif ($prop['tipo'] == 'modificar') {
                                        $tipo_badge = 'warning';
                                        $tipo_icono = '✏️';
                                    }
                                    ?>
                                    <span class="badge <?php echo $tipo_badge; ?>">
                                        <?php echo $tipo_icono; ?> <?php echo ucfirst($prop['tipo']); ?>
                                    </span>
                                </td>
                                <td>
                                    <strong><?php echo htmlspecialchars($prop['materia_codigo']); ?></strong><br>
                                    <small style="color: var(--gris-oscuro);">
                                        <?php echo htmlspecialchars($prop['materia_nombre']); ?>
                                    </small>
                                </td>
                                <td>
                                    <?php
                                    $estado_badge = 'warning';
                                    $estado_icono = '⏳';
                                    if ($prop['estado'] == 'aprobada') {
                                        $estado_badge = 'success';
                                        $estado_icono = '✓';
                                    } elseif ($prop['estado'] == 'rechazada') {
                                        $estado_badge = 'danger';
                                        $estado_icono = '✕';
                                    }
                                    ?>
                                    <span class="badge <?php echo $estado_badge; ?>">
                                        <?php echo $estado_icono; ?> <?php echo ucfirst($prop['estado']); ?>
                                    </span>
                                </td>
                                <td>
                                    <button onclick="verDetalles(<?php echo $prop['id']; ?>, '<?php echo htmlspecialchars(addslashes($prop['justificacion'])); ?>', '<?php echo $prop['respuesta_admin'] ?: ''; ?>')" 
                                            class="btn secondary" style="padding: 6px 12px;">
                                        👁️ Ver
                                    </button>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <div style="text-align: center; padding: 60px;">
                    <div style="font-size: 64px; margin-bottom: 16px;">📋</div>
                    <p style="color: var(--gris-oscuro); font-size: 18px;">No hay propuestas registradas</p>
                    <p style="color: var(--gris-oscuro);">Envía tu primera propuesta de cambio</p>
                </div>
                <?php endif; ?>
            </div>

            <!-- Modal Detalles -->
            <div id="modalDetalles" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 9999; align-items: center; justify-content: center;">
                <div class="card" style="width: 600px; max-width: 90%; margin: 0; animation: scaleIn 0.3s ease;">
                    <h3>Detalles de la Propuesta</h3>
                    <div>
                        <label>Justificación:</label>
                        <p id="detalleJustificacion" style="padding: 12px; background: var(--gris); border-radius: 8px; margin-bottom: 16px;"></p>
                        
                        <label>Respuesta del Administrador:</label>
                        <p id="detalleRespuesta" style="padding: 12px; background: var(--gris); border-radius: 8px;"></p>
                    </div>
                    <button onclick="cerrarModal()" class="btn secondary" style="margin-top: 20px;">Cerrar</button>
                </div>
            </div>
        </div>
    </div>

    <script src="../../assets/js/main.js"></script>
    <script>
        function verDetalles(id, justificacion, respuesta) {
            document.getElementById('detalleJustificacion').textContent = justificacion;
            document.getElementById('detalleRespuesta').textContent = respuesta || 'Sin respuesta aún';
            document.getElementById('modalDetalles').style.display = 'flex';
        }

        function cerrarModal() {
            document.getElementById('modalDetalles').style.display = 'none';
        }

        document.getElementById('modalDetalles').addEventListener('click', function(e) {
            if (e.target === this) cerrarModal();
        });
    </script>
</body>
</html>