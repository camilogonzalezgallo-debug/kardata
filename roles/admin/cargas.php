<?php
session_start();
if (!isset($_SESSION['id']) || $_SESSION['rol'] != 'admin') {
    header("Location: ../../index.php");
    exit();
}
include "../../config/conexion.php";

$mensaje = '';
$tipo_mensaje = '';

// Aprobar propuesta
if (isset($_GET['aprobar'])) {
    $id_propuesta = $_GET['aprobar'];
    
    $conn->begin_transaction();
    try {
        // Obtener datos de la propuesta
        $sql = "SELECT * FROM propuestas_cambio WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $id_propuesta);
        $stmt->execute();
        $propuesta = $stmt->get_result()->fetch_assoc();
        
        // Ejecutar la acción según el tipo
        if ($propuesta['tipo'] == 'agregar') {
            $sql = "INSERT INTO cargas_academicas (id_estudiante, id_materia, estado) VALUES (?, ?, 'Cursando')";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ii", $propuesta['id_estudiante'], $propuesta['id_materia']);
            $stmt->execute();
        } elseif ($propuesta['tipo'] == 'eliminar') {
            $sql = "DELETE FROM cargas_academicas WHERE id_estudiante = ? AND id_materia = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ii", $propuesta['id_estudiante'], $propuesta['id_materia']);
            $stmt->execute();
        }
        
        // Actualizar estado de la propuesta
        $sql = "UPDATE propuestas_cambio SET estado = 'aprobada', fecha_respuesta = NOW() WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $id_propuesta);
        $stmt->execute();
        
        $conn->commit();
        $mensaje = "Propuesta aprobada y ejecutada exitosamente";
        $tipo_mensaje = "success";
    } catch (Exception $e) {
        $conn->rollback();
        $mensaje = "Error al procesar la propuesta";
        $tipo_mensaje = "danger";
    }
}

// Rechazar propuesta
if (isset($_GET['rechazar'])) {
    $id_propuesta = $_GET['rechazar'];
    
    $sql = "UPDATE propuestas_cambio SET estado = 'rechazada', fecha_respuesta = NOW() WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id_propuesta);
    
    if ($stmt->execute()) {
        $mensaje = "Propuesta rechazada";
        $tipo_mensaje = "warning";
    }
}

// Obtener propuestas pendientes
$sql_pendientes = "SELECT pc.*, 
                   t.nombre as tutor_nombre,
                   e.nombre as estudiante_nombre,
                   m.nombre as materia_nombre,
                   m.codigo as materia_codigo
                   FROM propuestas_cambio pc
                   JOIN usuarios t ON pc.id_tutor = t.id
                   JOIN usuarios e ON pc.id_estudiante = e.id
                   JOIN materias m ON pc.id_materia = m.id
                   WHERE pc.estado = 'pendiente'
                   ORDER BY pc.fecha_propuesta DESC";
$propuestas = $conn->query($sql_pendientes);

// Obtener estadísticas de cargas (ahora en escala de 0–10)
$sql_stats = "SELECT 
              COUNT(*) as total,
              SUM(CASE WHEN estado = 'Cursando' THEN 1 ELSE 0 END) as cursando,
              SUM(CASE WHEN estado = 'Aprobado' THEN 1 ELSE 0 END) as aprobados,
              SUM(CASE WHEN estado = 'Rechazado' THEN 1 ELSE 0 END) as rechazados,
              AVG(CASE WHEN calificacion IS NOT NULL THEN calificacion/10 END) as promedio_general
              FROM cargas_academicas";
$stats = $conn->query($sql_stats)->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Validar Cargas | Kardata</title>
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
            <a href="cargas.php" class="active">📋 Validar Cargas</a>
        </div>

        <div class="main">
            <?php if ($mensaje): ?>
            <div class="alert <?php echo $tipo_mensaje; ?>">
                <?php echo $tipo_mensaje === 'success' ? '✓' : ($tipo_mensaje === 'warning' ? '⚠' : '✕'); ?> 
                <?php echo $mensaje; ?>
            </div>
            <?php endif; ?>

            <div class="stats-grid">
                <div class="stat-card">
                    <h4>Total Cargas</h4>
                    <p class="number"><?php echo $stats['total']; ?></p>
                </div>
                <div class="stat-card">
                    <h4>Cursando</h4>
                    <p class="number" style="color: var(--azul);"><?php echo $stats['cursando']; ?></p>
                </div>
                <div class="stat-card">
                    <h4>Aprobados</h4>
                    <p class="number" style="color: var(--success);"><?php echo $stats['aprobados']; ?></p>
                </div>
                <div class="stat-card">
                    <h4>Propuestas Pendientes</h4>
                    <p class="number" style="color: var(--warning);"><?php echo $propuestas->num_rows; ?></p>
                </div>
            </div>

            <div class="card">
                <h3>Propuestas de Cambio Pendientes</h3>
                <?php if ($propuestas->num_rows > 0): ?>
                <table class="table">
                    <thead>
                        <tr>
                            <th>Fecha</th>
                            <th>Tutor</th>
                            <th>Estudiante</th>
                            <th>Tipo</th>
                            <th>Materia</th>
                            <th>Justificación</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($prop = $propuestas->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo date('d/m/Y H:i', strtotime($prop['fecha_propuesta'])); ?></td>
                            <td><?php echo htmlspecialchars($prop['tutor_nombre']); ?></td>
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
                            <td style="max-width: 300px;">
                                <?php echo htmlspecialchars(substr($prop['justificacion'], 0, 100)); ?>
                                <?php if (strlen($prop['justificacion']) > 100) echo '...'; ?>
                            </td>
                            <td>
                                <button onclick="if(confirm('¿Aprobar esta propuesta?')) window.location.href='?aprobar=<?php echo $prop['id']; ?>'" 
                                        class="btn" style="padding: 6px 12px; margin-right: 6px;">
                                    ✓ Aprobar
                                </button>
                                <button onclick="if(confirm('¿Rechazar esta propuesta?')) window.location.href='?rechazar=<?php echo $prop['id']; ?>'" 
                                        class="btn danger" style="padding: 6px 12px;">
                                    ✕ Rechazar
                                </button>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
                <?php else: ?>
                <div style="text-align: center; padding: 60px;">
                    <div style="font-size: 64px; margin-bottom: 16px;">✅</div>
                    <p style="color: var(--gris-oscuro); font-size: 18px;">No hay propuestas pendientes</p>
                    <p style="color: var(--gris-oscuro);">Todas las solicitudes han sido procesadas</p>
                </div>
                <?php endif; ?>
            </div>

            <div class="card">
                <h3>Todas las Cargas Académicas</h3>
                <?php
                $sql_todas = "SELECT ca.*, 
                              e.nombre as estudiante_nombre,
                              m.nombre as materia_nombre,
                              m.codigo as materia_codigo,
                              m.creditos
                              FROM cargas_academicas ca
                              JOIN usuarios e ON ca.id_estudiante = e.id
                              JOIN materias m ON ca.id_materia = m.id
                              ORDER BY e.nombre, m.nombre";
                $todas_cargas = $conn->query($sql_todas);
                ?>
                <div style="max-height: 500px; overflow-y: auto;">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Estudiante</th>
                                <th>Materia</th>
                                <th>Créditos</th>
                                <th>Estado</th>
                                <th>Calificación</th>
                                <th>Fecha</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($carga = $todas_cargas->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($carga['estudiante_nombre']); ?></td>
                                <td>
                                    <strong><?php echo htmlspecialchars($carga['materia_codigo']); ?></strong> - 
                                    <?php echo htmlspecialchars($carga['materia_nombre']); ?>
                                </td>
                                <td><?php echo $carga['creditos']; ?></td>
                                <td>
                                    <?php
                                    $estado_badge = 'warning';
                                    if ($carga['estado'] == 'Aprobado') $estado_badge = 'success';
                                    elseif ($carga['estado'] == 'Rechazado') $estado_badge = 'danger';
                                    ?>
                                    <span class="badge <?php echo $estado_badge; ?>">
                                        <?php echo htmlspecialchars($carga['estado']); ?>
                                    </span>
                                </td>
                               <td>
    <?php if ($carga['calificacion']): ?>
        <?php 
            $calificacion10 = $carga['calificacion'] / 10;
            $color = ($calificacion10 >= 6) ? 'var(--success)' : 'var(--danger)';
        ?>
        <strong style="color: <?php echo $color; ?>">
            <?php echo number_format($calificacion10, 1) . " / 10"; ?>
        </strong>
    <?php else: ?>
        <span style="color: var(--gris-oscuro);">Pendiente</span>
    <?php endif; ?>
</td>

                                <td><?php echo date('d/m/Y', strtotime($carga['fecha_inscripcion'])); ?></td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script src="../../assets/js/main.js"></script>
</body>
</html>