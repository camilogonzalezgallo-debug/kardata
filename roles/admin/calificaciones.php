<?php
session_start();
if (!isset($_SESSION['id']) || $_SESSION['rol'] != 'admin') {
    header("Location: ../../index.php");
    exit();
}
include "../../config/conexion.php";

$mensaje = '';
$tipo_mensaje = '';

// Asignar calificación
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['asignar_calificacion'])) {
    $id_carga = $_POST['id_carga'];
    $calificacion = $_POST['calificacion']; // ahora se espera en escala 0–10
    $observaciones = $_POST['observaciones'];
    
    // Determinar estado según calificación (aprobado desde 6 en escala de 10)
    $estado = $calificacion >= 6 ? 'Aprobado' : 'Rechazado';
    
    $sql = "UPDATE cargas_academicas 
            SET calificacion = ?, estado = ?, observaciones = ?
            WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("dssi", $calificacion, $estado, $observaciones, $id_carga);
    
    if ($stmt->execute()) {
        $mensaje = "Calificación asignada exitosamente";
        $tipo_mensaje = "success";
    } else {
        $mensaje = "Error al asignar calificación";
        $tipo_mensaje = "danger";
    }
}

// Obtener cargas sin calificación o en curso
$sql_cargas = "SELECT ca.*, 
               e.nombre as estudiante_nombre,
               e.correo as estudiante_correo,
               m.nombre as materia_nombre,
               m.codigo as materia_codigo,
               m.creditos
               FROM cargas_academicas ca
               JOIN usuarios e ON ca.id_estudiante = e.id
               JOIN materias m ON ca.id_materia = m.id
               WHERE ca.estado = 'Cursando'
               ORDER BY e.nombre, m.nombre";
$cargas_pendientes = $conn->query($sql_cargas);

// Obtener todas las calificaciones asignadas
$sql_todas = "SELECT ca.*, 
              e.nombre as estudiante_nombre,
              m.nombre as materia_nombre,
              m.codigo as materia_codigo
              FROM cargas_academicas ca
              JOIN usuarios e ON ca.id_estudiante = e.id
              JOIN materias m ON ca.id_materia = m.id
              WHERE ca.calificacion IS NOT NULL
              ORDER BY ca.fecha_actualizacion DESC
              LIMIT 20";
$calificaciones_recientes = $conn->query($sql_todas);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Calificaciones | Kardata</title>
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
            <a href="materias.php">📚 Materias</a>
            <a href="cargas.php">📋 Validar Cargas</a>
            <a href="calificaciones.php" class="active">📝 Calificaciones</a>
        </div>

        <div class="main">
            <?php if ($mensaje): ?>
            <div class="alert <?php echo $tipo_mensaje; ?>">
                <?php echo $tipo_mensaje === 'success' ? '✓' : '✕'; ?> <?php echo $mensaje; ?>
            </div>
            <?php endif; ?>

            <div class="stats-grid">
                <div class="stat-card">
                    <h4>Materias Pendientes</h4>
                    <p class="number" style="color: var(--warning);">
                        <?php echo $cargas_pendientes->num_rows; ?>
                    </p>
                </div>
                <div class="stat-card">
                    <h4>Calificaciones Asignadas</h4>
                    <p class="number" style="color: var(--success);">
                        <?php echo $calificaciones_recientes->num_rows; ?>
                    </p>
                </div>
            </div>

            <div class="card">
                <h3>Materias Pendientes de Calificación</h3>
                <?php if ($cargas_pendientes->num_rows > 0): ?>
                <div style="max-height: 600px; overflow-y: auto;">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Estudiante</th>
                                <th>Materia</th>
                                <th>Créditos</th>
                                <th>Fecha Inscripción</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($carga = $cargas_pendientes->fetch_assoc()): ?>
                            <tr>
                                <td>
                                    <strong><?php echo htmlspecialchars($carga['estudiante_nombre']); ?></strong><br>
                                    <small style="color: var(--gris-oscuro);">
                                        <?php echo htmlspecialchars($carga['estudiante_correo']); ?>
                                    </small>
                                </td>
                                <td>
                                    <strong><?php echo htmlspecialchars($carga['materia_codigo']); ?></strong> - 
                                    <?php echo htmlspecialchars($carga['materia_nombre']); ?>
                                </td>
                                <td><?php echo $carga['creditos']; ?></td>
                                <td><?php echo date('d/m/Y', strtotime($carga['fecha_inscripcion'])); ?></td>
                                <td>
                                    <button onclick="abrirModalCalificacion(<?php echo $carga['id']; ?>, '<?php echo htmlspecialchars($carga['estudiante_nombre']); ?>', '<?php echo htmlspecialchars($carga['materia_nombre']); ?>')" 
                                            class="btn" style="padding: 6px 12px;">
                                        📝 Asignar Calificación
                                    </button>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <div style="text-align: center; padding: 60px;">
                    <div style="font-size: 64px; margin-bottom: 16px;">✅</div>
                    <p style="color: var(--gris-oscuro); font-size: 18px;">
                        No hay materias pendientes de calificación
                    </p>
                </div>
                <?php endif; ?>
            </div>

            <div class="card">
                <h3>Calificaciones Recientes</h3>
                <?php if ($calificaciones_recientes->num_rows > 0): ?>
                <table class="table">
                    <thead>
                        <tr>
                            <th>Estudiante</th>
                            <th>Materia</th>
                            <th>Calificación</th>
                            <th>Estado</th>
                            <th>Fecha</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($cal = $calificaciones_recientes->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($cal['estudiante_nombre']); ?></td>
                            <td>
                                <strong><?php echo htmlspecialchars($cal['materia_codigo']); ?></strong> - 
                                <?php echo htmlspecialchars($cal['materia_nombre']); ?>
                            </td>
                            <td>
                                <strong style="font-size: 18px; color: <?php echo $cal['calificacion'] >= 70 ? 'var(--success)' : 'var(--danger)'; ?>">
                                    <?php echo number_format($cal['calificacion'], 1); ?>
                                </strong>
                            </td>
                            <td>
                                <span class="badge <?php echo $cal['estado'] == 'Aprobado' ? 'success' : 'danger'; ?>">
                                    <?php echo $cal['estado']; ?>
                                </span>
                            </td>
                            <td><?php echo date('d/m/Y H:i', strtotime($cal['fecha_actualizacion'])); ?></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
                <?php else: ?>
                <p style="text-align: center; color: var(--gris-oscuro); padding: 40px;">
                    No hay calificaciones registradas
                </p>
                <?php endif; ?>
            </div>

            <!-- Modal Asignar Calificación -->
            <div id="modalCalificacion" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 9999; align-items: center; justify-content: center;">
                <div class="card" style="width: 500px; max-width: 90%; margin: 0; animation: scaleIn 0.3s ease;">
                    <h3>Asignar Calificación</h3>
                    <form method="POST">
                        <input type="hidden" name="id_carga" id="modalIdCarga">
                        
                        <div style="padding: 16px; background: var(--gris); border-radius: 10px; margin-bottom: 16px;">
                            <strong id="modalEstudiante"></strong><br>
                            <span id="modalMateria" style="color: var(--gris-oscuro);"></span>
                        </div>

                        <label>Calificación (0-100)</label>
                        <input type="number" name="calificacion" min="0" max="100" step="0.1" 
                               placeholder="Ej: 85.5" required>

                        <label>Observaciones (Opcional)</label>
                        <textarea name="observaciones" rows="3" 
                                  placeholder="Comentarios sobre el desempeño del estudiante..."></textarea>

                        <div style="display: flex; gap: 12px;">
                            <button type="submit" name="asignar_calificacion" class="btn">
                                ✓ Guardar Calificación
                            </button>
                            <button type="button" onclick="cerrarModalCalificacion()" class="btn secondary">
                                Cancelar
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script src="../../assets/js/main.js"></script>
    <script>
        function abrirModalCalificacion(id, estudiante, materia) {
            document.getElementById('modalIdCarga').value = id;
            document.getElementById('modalEstudiante').textContent = estudiante;
            document.getElementById('modalMateria').textContent = materia;
            document.getElementById('modalCalificacion').style.display = 'flex';
        }

        function cerrarModalCalificacion() {
            document.getElementById('modalCalificacion').style.display = 'none';
        }

        document.getElementById('modalCalificacion').addEventListener('click', function(e) {
            if (e.target === this) cerrarModalCalificacion();
        });
    </script>
</body>
</html>