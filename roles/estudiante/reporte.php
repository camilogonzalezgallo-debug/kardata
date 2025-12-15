<?php
session_start();
if (!isset($_SESSION['id']) || $_SESSION['rol'] != 'estudiante') {
    header("Location: ../../index.php");
    exit();
}
include "../../config/conexion.php";

$id_estudiante = $_SESSION['id'];

// Obtener información completa
$sql = "SELECT u.*,
        COUNT(DISTINCT ca.id) as total_materias,
        SUM(CASE WHEN ca.estado = 'Cursando' THEN 1 ELSE 0 END) as cursando,
        SUM(CASE WHEN ca.estado = 'Aprobado' THEN 1 ELSE 0 END) as aprobadas,
        SUM(CASE WHEN ca.estado = 'Aprobado' THEN m.creditos ELSE 0 END) as creditos,
        AVG(CASE WHEN ca.estado = 'Aprobado' AND ca.calificacion IS NOT NULL THEN ca.calificacion/10 END) as promedio
        FROM usuarios u
        LEFT JOIN cargas_academicas ca ON u.id = ca.id_estudiante
        LEFT JOIN materias m ON ca.id_materia = m.id
        WHERE u.id = ?
        GROUP BY u.id";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id_estudiante);
$stmt->execute();
$estudiante = $stmt->get_result()->fetch_assoc();

// Obtener materias
$sql_materias = "SELECT ca.*, m.nombre, m.codigo, m.creditos
                 FROM cargas_academicas ca
                 JOIN materias m ON ca.id_materia = m.id
                 WHERE ca.id_estudiante = ?
                 ORDER BY ca.estado, m.nombre";
$stmt = $conn->prepare($sql_materias);
$stmt->bind_param("i", $id_estudiante);
$stmt->execute();
$materias = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reporte Académico - <?php echo htmlspecialchars($estudiante['nombre']); ?></title>
    <link rel="stylesheet" href="../../assets/css/style.css">
    <style>
        @media print {
            .no-print { display: none !important; }
            body { background: white; }
            .card { box-shadow: none; page-break-inside: avoid; }
        }
    </style>
</head>
<body>
    <div class="header no-print">
        <div class="logo-box">
            <div class="logo-placeholder">K</div>
            <h1>Kardata - Estudiante</h1>
        </div>
        <div>
            <button onclick="window.print()" class="btn">🖨️ Imprimir</button>
            <a href="dashboard.php" class="btn secondary">← Volver</a>
            <a href="../../logout.php" class="btn danger">Salir</a>
        </div>
    </div>

    <div style="max-width: 900px; margin: 40px auto; padding: 20px;">
        <!-- Encabezado del Reporte -->
        <div class="card" style="text-align: center; background: linear-gradient(135deg, var(--azul-oscuro) 0%, var(--azul) 100%); color: white;">
            <h1 style="margin: 0 0 12px 0; color: white;">KARDATA</h1>
            <h2 style="margin: 0 0 8px 0; color: white; font-weight: 400;">
                Reporte de Carga Académica
            </h2>
            <p style="margin: 0; opacity: 0.9;">
                Fecha de emisión: <?php echo date('d/m/Y'); ?>
            </p>
        </div>

        <!-- Información del Estudiante -->
        <div class="card">
            <h3>Información del Estudiante</h3>
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
                <div>
                    <strong>Nombre:</strong><br>
                    <?php echo htmlspecialchars($estudiante['nombre']); ?>
                </div>
                <div>
                    <strong>Correo:</strong><br>
                    <?php echo htmlspecialchars($estudiante['correo']); ?>
                </div>
                <div>
                    <strong>Fecha de Registro:</strong><br>
                    <?php echo date('d/m/Y', strtotime($estudiante['fecha_registro'])); ?>
                </div>
                <div>
                    <strong>Estado:</strong><br>
                    <span class="badge success">Activo</span>
                </div>
            </div>
        </div>

        <!-- Estadísticas -->
        <div class="card">
            <h3>Resumen Académico</h3>
            <div style="display: grid; grid-template-columns: repeat(5, 1fr); gap: 16px;">
                <div style="text-align: center; padding: 20px; background: var(--gris); border-radius: 10px;">
                    <div style="font-size: 32px; font-weight: 700; color: var(--azul-oscuro);">
                        <?php echo $estudiante['total_materias']; ?>
                    </div>
                    <small style="color: var(--gris-oscuro);">Total Materias</small>
                </div>
                <div style="text-align: center; padding: 20px; background: var(--gris); border-radius: 10px;">
                    <div style="font-size: 32px; font-weight: 700; color: var(--azul);">
                        <?php echo $estudiante['cursando']; ?>
                    </div>
                    <small style="color: var(--gris-oscuro);">Cursando</small>
                </div>
                <div style="text-align: center; padding: 20px; background: var(--gris); border-radius: 10px;">
                    <div style="font-size: 32px; font-weight: 700; color: var(--success);">
                        <?php echo $estudiante['aprobadas']; ?>
                    </div>
                    <small style="color: var(--gris-oscuro);">Aprobadas</small>
                </div>
                <div style="text-align: center; padding: 20px; background: var(--gris); border-radius: 10px;">
                    <div style="font-size: 32px; font-weight: 700; color: var(--turquesa);">
                        <?php echo $estudiante['creditos']; ?>
                    </div>
                    <small style="color: var(--gris-oscuro);">Créditos</small>
                </div>
                <div style="text-align: center; padding: 20px; background: var(--gris); border-radius: 10px;">
                    <div style="font-size: 32px; font-weight: 700; color: <?php echo $estudiante['promedio'] >= 8 ? 'var(--success)' : 'var(--warning)'; ?>">
                        <?php echo $estudiante['promedio'] ? number_format($estudiante['promedio'], 1) . " / 10" : 'N/A'; ?>
                    </div>
                    <small style="color: var(--gris-oscuro);">Promedio</small>
                </div>
            </div>
        </div>

        <!-- Detalle de Materias -->
        <div class="card">
            <h3>Detalle de Materias Inscritas</h3>
            <?php if ($materias->num_rows > 0): ?>
            <table class="table">
                <thead>
                    <tr>
                        <th>Código</th>
                        <th>Materia</th>
                        <th>Créditos</th>
                        <th>Estado</th>
                        <th>Calificación</th>
                        <th>Fecha</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($mat = $materias->fetch_assoc()): ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars($mat['codigo']); ?></strong></td>
                        <td><?php echo htmlspecialchars($mat['nombre']); ?></td>
                        <td><?php echo $mat['creditos']; ?></td>
                        <td>
                            <?php
                            $badge = 'warning';
                            if ($mat['estado'] == 'Aprobado') $badge = 'success';
                            elseif ($mat['estado'] == 'Rechazado') $badge = 'danger';
                            ?>
                            <span class="badge <?php echo $badge; ?>">
                                <?php echo $mat['estado']; ?>
                            </span>
                        </td>
                        <td>
                            <?php if ($mat['calificacion']): ?>
                                <strong style="color: <?php echo ($mat['calificacion']/10) >= 6 ? 'var(--success)' : 'var(--danger)'; ?>">
                                    <?php echo number_format($mat['calificacion']/10, 1) . " / 10"; ?>
                                </strong>
                            <?php else: ?>
                                <span style="color: var(--gris-oscuro);">Pendiente</span>
                            <?php endif; ?>
                        </td>
                                               <td><?php echo date('d/m/Y', strtotime($mat['fecha_inscripcion'])); ?></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
            <?php else: ?>
            <p style="text-align: center; color: var(--gris-oscuro); padding: 40px;">
                No hay materias registradas
            </p>
            <?php endif; ?>
        </div>

        <!-- Pie de página -->
        <div style="text-align: center; margin-top: 40px; padding: 20px; border-top: 2px solid var(--gris);">
            <p style="color: var(--gris-oscuro); margin: 0;">
                <strong>KARDATA - Sistema de Cargas Académicas</strong><br>
                Este documento es un reporte oficial generado automáticamente<br>
                Fecha y hora de generación: <?php echo date('d/m/Y H:i:s'); ?>
            </p>
        </div>
    </div>

    <script src="../../assets/js/main.js"></script>
</body>
</html>
