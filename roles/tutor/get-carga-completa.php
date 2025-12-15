<?php
session_start();
if (!isset($_SESSION['id']) || $_SESSION['rol'] != 'tutor') {
    exit('No autorizado');
}

include "../../config/conexion.php";

$id_estudiante = $_GET['id'] ?? 0;
$id_tutor = $_SESSION['id'];

// Verificar que el estudiante pertenece al tutor
$sql_check = "SELECT * FROM tutor_estudiante WHERE id_tutor = ? AND id_estudiante = ? AND activa = 1";
$stmt = $conn->prepare($sql_check);
$stmt->bind_param("ii", $id_tutor, $id_estudiante);
$stmt->execute();

if ($stmt->get_result()->num_rows == 0) {
    exit('<div class="alert danger">No tienes permiso para ver este estudiante</div>');
}

// Obtener información del estudiante (promedio en escala 0–10)
$sql_est = "SELECT u.*,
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
$stmt = $conn->prepare($sql_est);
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

<div style="background: linear-gradient(135deg, var(--azul) 0%, var(--turquesa) 100%); color: white; padding: 24px; border-radius: 12px; margin-bottom: 24px;">
    <h3 style="margin: 0 0 8px 0; color: white;">
        <?php echo htmlspecialchars($estudiante['nombre']); ?>
    </h3>
    <p style="margin: 0; opacity: 0.9;">
        <?php echo htmlspecialchars($estudiante['correo']); ?>
    </p>
</div>

<div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 12px; margin-bottom: 24px;">
    <div style="padding: 16px; background: var(--gris); border-radius: 10px; text-align: center;">
        <div style="font-size: 24px; font-weight: 700; color: var(--azul-oscuro);">
            <?php echo $estudiante['total_materias']; ?>
        </div>
        <small style="color: var(--gris-oscuro);">Total Materias</small>
    </div>
    <div style="padding: 16px; background: var(--gris); border-radius: 10px; text-align: center;">
        <div style="font-size: 24px; font-weight: 700; color: var(--azul);">
            <?php echo $estudiante['cursando']; ?>
        </div>
        <small style="color: var(--gris-oscuro);">Cursando</small>
    </div>
    <div style="padding: 16px; background: var(--gris); border-radius: 10px; text-align: center;">
        <div style="font-size: 24px; font-weight: 700; color: var(--success);">
            <?php echo $estudiante['aprobadas']; ?>
        </div>
        <small style="color: var(--gris-oscuro);">Aprobadas</small>
    </div>
    <div style="padding: 16px; background: var(--gris); border-radius: 10px; text-align: center;">
        <div style="font-size: 24px; font-weight: 700; color: var(--turquesa);">
            <?php echo $estudiante['promedio'] ? number_format($estudiante['promedio'], 1) . " / 10" : 'N/A'; ?>
        </div>
        <small style="color: var(--gris-oscuro);">Promedio</small>
    </div>
</div>

<h4 style="margin-bottom: 16px;">Materias Inscritas</h4>

<?php if ($materias->num_rows > 0): ?>
<table class="table">
    <thead>
        <tr>
            <th>Código</th>
            <th>Materia</th>
            <th>Créditos</th>
            <th>Estado</th>
            <th>Calificación</th>
            <th>Acciones</th>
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
                $estado_badge = 'warning';
                if ($mat['estado'] == 'Aprobado') $estado_badge = 'success';
                elseif ($mat['estado'] == 'Rechazado') $estado_badge = 'danger';
                ?>
                <span class="badge <?php echo $estado_badge; ?>">
                    <?php echo htmlspecialchars($mat['estado']); ?>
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
            <td>
                <?php if ($mat['estado'] == 'Cursando'): ?>
                <button onclick="if(confirm('¿Dar de baja esta materia?')) window.location.href='inscribir-materias.php?baja=<?php echo $mat['id']; ?>&estudiante=<?php echo $id_estudiante; ?>'" 
                        class="btn danger" style="padding: 6px 12px; font-size: 12px;">
                    ➖ Dar de Baja
                </button>
                <?php else: ?>
                    <span style="color: var(--gris-oscuro); font-size: 12px;">Finalizada</span>
                <?php endif; ?>
            </td>
        </tr>
        <?php endwhile; ?>
    </tbody>
</table>

<div style="margin-top: 24px; padding: 16px; background: var(--gris); border-radius: 10px;">
    <strong>Resumen:</strong>
    <ul style="margin: 8px 0 0 0; padding-left: 20px; color: var(--gris-oscuro);">
        <li>Total de créditos acumulados: <strong><?php echo $estudiante['creditos']; ?></strong></li>
        <li>Materias en curso: <strong><?php echo $estudiante['cursando']; ?></strong></li>
        <li>Materias aprobadas: <strong><?php echo $estudiante['aprobadas']; ?></strong></li>
        <li>Promedio general: <strong><?php echo $estudiante['promedio'] ? number_format($estudiante['promedio'], 2) . " / 10" : 'N/A'; ?></strong></li>
    </ul>
</div>

<?php else: ?>
<div style="text-align: center; padding: 60px;">
    <div style="font-size: 64px; margin-bottom: 16px;">📚</div>
    <p style="color: var(--gris-oscuro); font-size: 18px;">
        El estudiante no tiene materias inscritas
    </p>
    <button onclick="cerrarModalCarga(); setTimeout(() => document.getElementById('selectEstudiante').value='<?php echo $id_estudiante; ?>', 300);" 
            class="btn" style="margin-top: 16px;">
        ➕ Inscribir Primera Materia
    </button>
</div>
<?php endif; ?>
