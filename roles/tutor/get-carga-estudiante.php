<?php
session_start();
if (!isset($_SESSION['id']) || $_SESSION['rol'] != 'tutor') {
    exit('No autorizado');
}

include "../../config/conexion.php";

$id_estudiante = $_GET['id'] ?? 0;

$sql = "SELECT ca.*, m.nombre, m.codigo, m.creditos
        FROM cargas_academicas ca
        JOIN materias m ON ca.id_materia = m.id
        WHERE ca.id_estudiante = ?
        ORDER BY m.nombre";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id_estudiante);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    echo '<table class="table" style="margin: 0;">
            <thead>
                <tr>
                    <th>Código</th>
                    <th>Materia</th>
                    <th>Créditos</th>
                    <th>Estado</th>
                    <th>Calificación</th>
                </tr>
            </thead>
            <tbody>';
    
    while ($materia = $result->fetch_assoc()) {
        $estado_badge = 'warning';
        if ($materia['estado'] == 'Aprobado') $estado_badge = 'success';
        elseif ($materia['estado'] == 'Rechazado') $estado_badge = 'danger';
        
        echo '<tr>
                <td><strong>' . htmlspecialchars($materia['codigo']) . '</strong></td>
                <td>' . htmlspecialchars($materia['nombre']) . '</td>
                <td>' . $materia['creditos'] . '</td>
                <td><span class="badge ' . $estado_badge . '">' . htmlspecialchars($materia['estado']) . '</span></td>
                <td>';
        
        if ($materia['calificacion']) {
            // Mostrar en escala de 0–10
            $calificacion10 = $materia['calificacion'] / 10;
            $color = ($calificacion10 >= 6) ? 'var(--success)' : 'var(--danger)';
            echo '<strong style="color:' . $color . ';">' . number_format($calificacion10, 1) . ' / 10</strong>';
        } else {
            echo '<span style="color: var(--gris-oscuro);">Pendiente</span>';
        }
        
        echo '</td>
              </tr>';
    }
    
    echo '</tbody></table>';
} else {
    echo '<div style="text-align: center; padding: 40px;">
            <p style="color: var(--gris-oscuro);">El estudiante no tiene materias inscritas</p>
          </div>';
}
?>
