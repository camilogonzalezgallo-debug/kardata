<?php
session_start();
if (!isset($_SESSION['id']) || $_SESSION['rol'] != 'admin') {
    exit('No autorizado');
}

include "../../config/conexion.php";

$id_tutor = $_GET['id_tutor'] ?? 0;

$sql = "SELECT u.*, te.fecha_asignacion,
        COUNT(DISTINCT ca.id) as total_materias,
        AVG(CASE WHEN ca.estado = 'Aprobado' AND ca.calificacion IS NOT NULL THEN ca.calificacion/10 END) as promedio
        FROM usuarios u
        JOIN tutor_estudiante te ON u.id = te.id_estudiante
        LEFT JOIN cargas_academicas ca ON u.id = ca.id_estudiante
        WHERE te.id_tutor = ? AND te.activa = 1
        GROUP BY u.id
        ORDER BY u.nombre";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id_tutor);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    echo '<table class="table" style="margin: 0;">
            <thead>
                <tr>
                    <th>Nombre</th>
                    <th>Correo</th>
                    <th>Materias</th>
                    <th>Promedio</th>
                    <th>Fecha Asignación</th>
                </tr>
            </thead>
            <tbody>';
    
    while ($est = $result->fetch_assoc()) {
        echo '<tr>
                <td>' . htmlspecialchars($est['nombre']) . '</td>
                <td>' . htmlspecialchars($est['correo']) . '</td>
                <td><span class="badge success">' . $est['total_materias'] . '</span></td>
                <td>' . ($est['promedio'] ? number_format($est['promedio'], 1) . " / 10" : 'N/A') . '</td>
                <td>' . date('d/m/Y', strtotime($est['fecha_asignacion'])) . '</td>
              </tr>';
    }
    
    echo '</tbody></table>';
} else {
    echo '<div style="text-align: center; padding: 40px;">
            <p style="color: var(--gris-oscuro);">No hay estudiantes asignados a este tutor</p>
          </div>';
}
?>
