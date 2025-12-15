<?php
session_start();
if (!isset($_SESSION['id']) || $_SESSION['rol'] != 'estudiante') {
    header("Location: ../../index.php");
    exit();
}
include "../../config/conexion.php";

$id_estudiante = $_SESSION['id'];

// Obtener información del estudiante
$sql_est = "SELECT * FROM usuarios WHERE id = ?";
$stmt = $conn->prepare($sql_est);
$stmt->bind_param("i", $id_estudiante);
$stmt->execute();
$estudiante = $stmt->get_result()->fetch_assoc();

// Obtener estadísticas
$sql_stats = "SELECT 
              COUNT(*) as total_materias,
              SUM(CASE WHEN estado = 'Aprobado' THEN 1 ELSE 0 END) as aprobadas,
              SUM(CASE WHEN estado = 'Rechazado' THEN 1 ELSE 0 END) as reprobadas,
              SUM(CASE WHEN estado = 'Cursando' THEN 1 ELSE 0 END) as cursando,
              AVG(CASE WHEN calificacion IS NOT NULL THEN calificacion END) as promedio_general,
              MAX(calificacion) as mejor_calificacion,
              MIN(CASE WHEN calificacion IS NOT NULL THEN calificacion END) as peor_calificacion,
              SUM(CASE WHEN estado = 'Aprobado' THEN m.creditos ELSE 0 END) as creditos_acumulados
              FROM cargas_academicas ca
              JOIN materias m ON ca.id_materia = m.id
              WHERE ca.id_estudiante = ?";
$stmt = $conn->prepare($sql_stats);
$stmt->bind_param("i", $id_estudiante);
$stmt->execute();
$stats = $stmt->get_result()->fetch_assoc();

// Obtener todas las calificaciones
$sql_calif = "SELECT ca.*, m.nombre, m.codigo, m.creditos
              FROM cargas_academicas ca
              JOIN materias m ON ca.id_materia = m.id
              WHERE ca.id_estudiante = ?
              ORDER BY 
                CASE ca.estado 
                  WHEN 'Cursando' THEN 1
                  WHEN 'Aprobado' THEN 2
                  WHEN 'Rechazado' THEN 3
                END,
                ca.fecha_actualizacion DESC";
$stmt = $conn->prepare($sql_calif);
$stmt->bind_param("i", $id_estudiante);
$stmt->execute();
$calificaciones = $stmt->get_result();

// Agrupar por semestre (simulado por fecha)
$materias_agrupadas = [];
while ($mat = $calificaciones->fetch_assoc()) {
    $year = date('Y', strtotime($mat['fecha_inscripcion']));
    $month = date('n', strtotime($mat['fecha_inscripcion']));
    
    // Determinar semestre
    if ($month >= 1 && $month <= 6) {
        $semestre = "$year - Enero-Junio";
    } else {
        $semestre = "$year - Julio-Diciembre";
    }
    
    if (!isset($materias_agrupadas[$semestre])) {
        $materias_agrupadas[$semestre] = [];
    }
    $materias_agrupadas[$semestre][] = $mat;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mis Calificaciones | Kardata</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
</head>
<body>
    <div class="header">
        <div class="logo-box">
            <div class="logo-placeholder">K</div>
            <h1>Kardata - Estudiante</h1>
        </div>
        <div>
            <span style="margin-right: 16px;">Hola, <?php echo htmlspecialchars(explode(' ', $estudiante['nombre'])[0]); ?></span>
            <a href="../../logout.php" class="btn danger">Salir</a>
        </div>
    </div>

    <div class="container">
        <div class="sidebar">
            <a href="dashboard.php">📊 Inicio</a>
            <a href="mi-carga.php">📚 Mi Carga Académica</a>
            <a href="calificaciones.php" class="active">📝 Calificaciones</a>
            <a href="horario.php">📅 Horario</a>
            <a href="progreso.php">📈 Progreso</a>
            <a href="reporte.php">📄 Generar Reporte</a>
        </div>

        <div class="main">
            <div class="card" style="background: linear-gradient(135deg, var(--azul-oscuro) 0%, var(--azul) 50%, var(--turquesa) 100%); color: white; margin-bottom: 32px;">
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <div>
                        <h2 style="margin: 0 0 8px 0; color: white;">
                            Historial de Calificaciones 📝
                        </h2>
                        <p style="margin: 0; opacity: 0.9;">
                            <?php echo htmlspecialchars($estudiante['nombre']); ?>
                        </p>
                    </div>
                    <div style="text-align: right;">
                        <div style="font-size: 56px; font-weight: 700; line-height: 1;">
                            <?php 
                            // CAMBIO 1: Promedio General (Dividir por 10)
                            echo $stats['promedio_general'] ? number_format($stats['promedio_general'] / 10, 1) : 'N/A'; 
                            ?>
                        </div>
                        <small style="opacity: 0.9; font-size: 14px;">Promedio General</small>
                    </div>
                </div>
            </div>

            <!-- Estadísticas Generales -->
            <div class="stats-grid" style="grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));">
                <div class="stat-card">
                    <h4>Total Materias</h4>
                    <p class="number"><?php echo $stats['total_materias']; ?></p>
                </div>
                <div class="stat-card">
                    <h4>Aprobadas</h4>
                    <p class="number" style="color: var(--success);"><?php echo $stats['aprobadas']; ?></p>
                </div>
                <div class="stat-card">
                    <h4>Reprobadas</h4>
                    <p class="number" style="color: var(--danger);"><?php echo $stats['reprobadas']; ?></p>
                </div>
                <div class="stat-card">
                    <h4>Cursando</h4>
                    <p class="number" style="color: var(--azul);"><?php echo $stats['cursando']; ?></p>
                </div>
                <div class="stat-card">
                    <h4>Mejor Nota</h4>
                    <p class="number" style="color: var(--success);">
                        <?php 
                        // CAMBIO 2: Mejor Calificación (Dividir por 10)
                        echo $stats['mejor_calificacion'] ? number_format($stats['mejor_calificacion'] / 10, 1) : 'N/A'; 
                        ?>
                    </p>
                </div>
                <div class="stat-card">
                    <h4>Créditos</h4>
                    <p class="number" style="color: var(--turquesa);"><?php echo $stats['creditos_acumulados']; ?></p>
                </div>
            </div>

            <!-- Gráfica de Rendimiento -->
            <div class="card">
                <h3>Rendimiento Académico</h3>
                <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 24px;">
                    <div>
                        <canvas id="graficoRendimiento" style="max-height: 300px;"></canvas>
                    </div>
                    <div>
                        <h4 style="margin-top: 0;">Distribución de Notas</h4>
                        <div style="display: flex; flex-direction: column; gap: 12px;">
                            <?php
                            $rangos = [
                                ['min' => 90, 'max' => 100, 'label' => 'Excelente (9.0-10.0)', 'color' => 'var(--success)'],
                                ['min' => 80, 'max' => 89, 'label' => 'Muy Bien (8.0-8.9)', 'color' => 'var(--turquesa)'],
                                ['min' => 70, 'max' => 79, 'label' => 'Bien (7.0-7.9)', 'color' => 'var(--azul)'],
                                ['min' => 0, 'max' => 69, 'label' => 'Reprobado (<7.0)', 'color' => 'var(--danger)']
                            ];
                            
                            $calificaciones->data_seek(0);
                            foreach ($rangos as $rango):
                                $count = 0;
                                $calificaciones->data_seek(0);
                                while ($c = $calificaciones->fetch_assoc()) {
                                    if ($c['calificacion'] && $c['calificacion'] >= $rango['min'] && $c['calificacion'] <= $rango['max']) {
                                        $count++;
                                    }
                                }
                                $porcentaje = $stats['total_materias'] > 0 ? ($count / $stats['total_materias']) * 100 : 0;
                            ?>
                            <div>
                                <div style="display: flex; justify-content: space-between; margin-bottom: 4px;">
                                    <small style="color: var(--gris-oscuro);"><?php echo $rango['label']; ?></small>
                                    <small style="font-weight: 600;"><?php echo $count; ?></small>
                                </div>
                                <div style="height: 8px; background: #E5E7EB; border-radius: 4px; overflow: hidden;">
                                    <div style="height: 100%; width: <?php echo round($porcentaje); ?>%; background: <?php echo $rango['color']; ?>; transition: width 1s ease;"></div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Calificaciones por Semestre -->
            <?php foreach ($materias_agrupadas as $semestre => $materias): ?>
            <div class="card">
                <h3>📅 <?php echo $semestre; ?></h3>
                <?php
                $promedio_semestre = 0;
                $total_calif = 0;
                foreach ($materias as $m) {
                    if ($m['calificacion']) {
                        $promedio_semestre += $m['calificacion'];
                        $total_calif++;
                    }
                }
                $promedio_semestre = $total_calif > 0 ? $promedio_semestre / $total_calif : 0;
                ?>
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; padding: 12px; background: var(--gris); border-radius: 8px;">
                    <span><strong>Promedio del Semestre:</strong></span>
                    <span style="font-size: 24px; font-weight: 700; color: <?php echo $promedio_semestre >= 80 ? 'var(--success)' : 'var(--warning)'; ?>">
                        <?php 
                        // CAMBIO 3: Promedio Semestral (Dividir por 10)
                        echo $promedio_semestre > 0 ? number_format($promedio_semestre / 10, 1) : 'N/A'; 
                        ?>
                    </span>
                </div>

                <table class="table">
                    <thead>
                        <tr>
                            <th>Código</th>
                            <th>Materia</th>
                            <th>Créditos</th>
                            <th>Calificación</th>
                            <th>Estado</th>
                            <th>Observaciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($materias as $mat): ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($mat['codigo']); ?></strong></td>
                            <td><?php echo htmlspecialchars($mat['nombre']); ?></td>
                            <td><?php echo $mat['creditos']; ?></td>
                            <td>
                                <?php if ($mat['calificacion']): ?>
                                    <div style="display: flex; align-items: center; gap: 8px;">
                                        <strong style="font-size: 24px; color: <?php echo $mat['calificacion'] >= 70 ? 'var(--success)' : 'var(--danger)'; ?>">
                                            <?php 
                                            // CAMBIO 4: Calificación por Materia (Dividir por 10)
                                            echo number_format($mat['calificacion'] / 10, 1); 
                                            ?>
                                        </strong>
                                        <?php if ($mat['calificacion'] >= 90): ?>
                                            <span style="font-size: 20px;">🏆</span>
                                        <?php elseif ($mat['calificacion'] >= 80): ?>
                                            <span style="font-size: 20px;">⭐</span>
                                        <?php endif; ?>
                                    </div>
                                <?php else: ?>
                                    <span class="badge warning">Pendiente</span>
                                <?php endif; ?>
                            </td>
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
                                <?php if ($mat['observaciones']): ?>
                                    <button onclick="verObservaciones('<?php echo htmlspecialchars(addslashes($mat['observaciones'])); ?>', '<?php echo htmlspecialchars($mat['nombre']); ?>')" 
                                            class="btn secondary" style="padding: 4px 8px; font-size: 12px;">
                                        👁️ Ver
                                    </button>
                                <?php else: ?>
                                    <span style="color: var(--gris-oscuro); font-size: 12px;">Sin observaciones</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endforeach; ?>

            <!-- Resto del código (sin cambios) ... -->
        </div>
    </div>

    <script src="../../assets/js/main.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        // Gráfico de rendimiento
        const ctx = document.getElementById('graficoRendimiento');
        if (ctx) {
            new Chart(ctx, {
                type: 'line',
                data: {
                    labels: [<?php 
                        $calificaciones->data_seek(0);
                        $labels = [];
                        while ($c = $calificaciones->fetch_assoc()) {
                            if ($c['calificacion']) {
                                $labels[] = "'" . $c['codigo'] . "'";
                            }
                        }
                        echo implode(',', array_slice($labels, -10));
                    ?>],
                    datasets: [{
                        label: 'Calificaciones',
                        data: [<?php 
                            $calificaciones->data_seek(0);
                            $data = [];
                            while ($c = $calificaciones->fetch_assoc()) {
                                if ($c['calificacion']) {
                                    $data[] = $c['calificacion'] / 10; // **CAMBIO 5: Datos del Gráfico (Dividir por 10)**
                                }
                            }
                            echo implode(',', array_slice($data, -10));
                        ?>],
                        borderColor: 'rgb(14, 92, 173)',
                        backgroundColor: 'rgba(14, 92, 173, 0.1)',
                        tension: 0.4,
                        fill: true
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            display: false
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            max: 10, // **CAMBIO 6: Eje Y del Gráfico (Máximo a 10)**
                            ticks: {
                                stepSize: 2 // El paso de 2 es adecuado para una escala 0-10
                            }
                        }
                    }
                }
            });
        }

        function verObservaciones(texto, materia) {
            document.getElementById('materiaObservacion').textContent = materia;
            document.getElementById('textoObservacion').textContent = texto;
            document.getElementById('modalObservaciones').style.display = 'flex';
        }

        function cerrarModal() {
            document.getElementById('modalObservaciones').style.display = 'none';
        }

        document.getElementById('modalObservaciones').addEventListener('click', function(e) {
            if (e.target === this) cerrarModal();
        });
    </script>
</body>
</html>