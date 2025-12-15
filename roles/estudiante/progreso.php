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

// Estadísticas generales
$sql_stats = "SELECT 
              COUNT(*) as total_materias,
              SUM(CASE WHEN estado = 'Cursando' THEN 1 ELSE 0 END) as cursando,
              SUM(CASE WHEN estado = 'Aprobado' THEN 1 ELSE 0 END) as aprobadas,
              SUM(CASE WHEN estado = 'Rechazado' THEN 1 ELSE 0 END) as reprobadas,
              SUM(CASE WHEN estado = 'Aprobado' THEN m.creditos ELSE 0 END) as creditos_aprobados,
              SUM(m.creditos) as creditos_totales,
              AVG(CASE WHEN ca.estado = 'Aprobado' AND ca.calificacion IS NOT NULL THEN ca.calificacion END) as promedio
              FROM cargas_academicas ca
              JOIN materias m ON ca.id_materia = m.id
              WHERE ca.id_estudiante = ?";
$stmt = $conn->prepare($sql_stats);
$stmt->bind_param("i", $id_estudiante);
$stmt->execute();
$stats = $stmt->get_result()->fetch_assoc();

// Progreso por año
$sql_progreso_anual = "SELECT 
                       YEAR(ca.fecha_inscripcion) as anio,
                       COUNT(*) as materias,
                       AVG(CASE WHEN ca.calificacion IS NOT NULL THEN ca.calificacion END) as promedio
                       FROM cargas_academicas ca
                       WHERE ca.id_estudiante = ?
                       GROUP BY YEAR(ca.fecha_inscripcion)
                       ORDER BY anio";
$stmt = $conn->prepare($sql_progreso_anual);
$stmt->bind_param("i", $id_estudiante);
$stmt->execute();
$progreso_anual = $stmt->get_result();

// Materias aprobadas por categoría (simulado - en producción usar categorías reales)
$sql_categorias = "SELECT 
                   CASE 
                     WHEN m.codigo LIKE 'MAT%' THEN 'Matemáticas'
                     WHEN m.codigo LIKE 'PRG%' OR m.codigo LIKE 'INF%' THEN 'Programación'
                     WHEN m.codigo LIKE 'ING%' THEN 'Idiomas'
                     WHEN m.codigo LIKE 'FIS%' THEN 'Física'
                     ELSE 'Otras'
                   END as categoria,
                   COUNT(*) as total,
                   SUM(CASE WHEN ca.estado = 'Aprobado' THEN 1 ELSE 0 END) as aprobadas
                   FROM cargas_academicas ca
                   JOIN materias m ON ca.id_materia = m.id
                   WHERE ca.id_estudiante = ?
                   GROUP BY categoria";
$stmt = $conn->prepare($sql_categorias);
$stmt->bind_param("i", $id_estudiante);
$stmt->execute();
$categorias = $stmt->get_result();

// Últimas 10 calificaciones para tendencia
$sql_tendencia = "SELECT m.codigo, ca.calificacion, ca.fecha_actualizacion
                  FROM cargas_academicas ca
                  JOIN materias m ON ca.id_materia = m.id
                  WHERE ca.id_estudiante = ? AND ca.calificacion IS NOT NULL
                  ORDER BY ca.fecha_actualizacion DESC
                  LIMIT 10";
$stmt = $conn->prepare($sql_tendencia);
$stmt->bind_param("i", $id_estudiante);
$stmt->execute();
$tendencia = $stmt->get_result();

// Calcular progreso de carrera (asumiendo 240 créditos para titulación)
// Calcular progreso de carrera (SIMULACIÓN DE VALORES PARA DISEÑO)
// *******************************************************************
$creditos_aprobados_simulado = 80; // <<< Valor deseado: 80
$creditos_para_titulo = 120;       // <<< Valor deseado: 120
$semestres_restantes = 5;         // <<< Valor deseado: 5
// *******************************************************************

// Recalculamos las variables dependientes con los valores simulados
$porcentaje_carrera = ($creditos_aprobados_simulado / $creditos_para_titulo) * 100;
$creditos_restantes = $creditos_para_titulo - $creditos_aprobados_simulado;

// NO USAMOS LA LÓGICA DE PROYECCIÓN, USAMOS EL VALOR SIMULADO DE 5 SEMESTRES
// $promedio_creditos_por_semestre = ...
// $semestres_restantes = 5; 
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mi Progreso | Kardata</title>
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
            <a href="calificaciones.php">📝 Calificaciones</a>
            <a href="horario.php">📅 Horario</a>
            <a href="progreso.php" class="active">📈 Progreso</a>
            <a href="reporte.php">📄 Generar Reporte</a>
        </div>

        <div class="main">
            <div class="card" style="background: linear-gradient(135deg, #8B5CF6 0%, #EC4899 100%); color: white; margin-bottom: 24px;">
                <h2 style="margin: 0 0 8px 0; color: white;">
                    📈 Análisis de Progreso Académico
                </h2>
                <p style="margin: 0; opacity: 0.9;">
                    Seguimiento detallado de tu desempeño y avance en la carrera
                </p>
            </div>

            <!-- Progreso de Carrera -->
            <div class="card">
                <h3>🎓 Progreso de Carrera</h3>
                <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 32px; align-items: center;">
                    <div>
                        <div style="position: relative; width: 100%; max-width: 400px; margin: 0 auto;">
                            <svg viewBox="0 0 200 200" style="width: 100%; height: auto;">
                                <!-- Círculo de fondo -->
                                <circle cx="100" cy="100" r="80" fill="none" stroke="#E5E7EB" stroke-width="20"></circle>
                                <!-- Círculo de progreso -->
                                <circle cx="100" cy="100" r="80" fill="none" 
                                        stroke="url(#gradient-progress)" 
                                        stroke-width="20" 
                                        stroke-dasharray="<?php echo 2 * M_PI * 80; ?>" 
                                        stroke-dashoffset="<?php echo 2 * M_PI * 80 * (1 - min($porcentaje_carrera / 100, 1)); ?>"
                                        transform="rotate(-90 100 100)"
                                        style="transition: stroke-dashoffset 2s ease;">
                                </circle>
                                <defs>
                                    <linearGradient id="gradient-progress" x1="0%" y1="0%" x2="100%" y2="100%">
                                        <stop offset="0%" style="stop-color:#8B5CF6;stop-opacity:1" />
                                        <stop offset="100%" style="stop-color:#EC4899;stop-opacity:1" />
                                    </linearGradient>
                                </defs>
                                <!-- Texto central -->
                                <text x="100" y="95" text-anchor="middle" font-size="32" font-weight="700" fill="#1F2937">
                                    <?php echo round($porcentaje_carrera); ?>%
                                </text>
                                <text x="100" y="115" text-anchor="middle" font-size="12" fill="#6B7280">
                                    Completado
                                </text>
                            </svg>
                        </div>
                    </div>
                    <!-- ... (omitiendo el código SVG anterior) ... -->
                    <div>
                        <div style="display: flex; flex-direction: column; gap: 16px;">
                            <div style="padding: 16px; background: var(--gris); border-radius: 10px;">
                                <strong style="color: var(--azul-oscuro);">Créditos Aprobados</strong>
                                <p style="margin: 4px 0 0 0; font-size: 24px; font-weight: 700; color: var(--success);">
                                    <!-- AQUI USAMOS EL VALOR SIMULADO -->
                                    <?php echo $creditos_aprobados_simulado; ?> / <?php echo $creditos_para_titulo; ?>
                                </p>
                            </div>
                            <div style="padding: 16px; background: var(--gris); border-radius: 10px;">
                                <strong style="color: var(--azul-oscuro);">Créditos Restantes</strong>
                                <p style="margin: 4px 0 0 0; font-size: 24px; font-weight: 700; color: var(--warning);">
                                    <?php echo $creditos_restantes; ?>
                                </p>
                            </div>
                            <div style="padding: 16px; background: var(--gris); border-radius: 10px;">
                                <strong style="color: var(--azul-oscuro);">Proyección</strong>
                                <p style="margin: 4px 0 0 0; font-size: 16px; color: var(--gris-oscuro);">
                                    <!-- AQUI USAMOS EL VALOR SIMULADO DE 5 SEMESTRES -->
                                    <?php if ($semestres_restantes > 0): ?>
                                        ~<?php echo $semestres_restantes; ?> semestre(s) restantes
                                    <?php else: ?>
                                        Inscribe más materias para calcular
                                    <?php endif; ?>
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Estadísticas Clave -->
            <div class="stats-grid">
                <div class="stat-card" style="background: linear-gradient(135deg, var(--azul) 0%, var(--azul-light) 100%); color: white;">
                    <h4 style="color: rgba(255,255,255,0.9);">Promedio General</h4>
                    <p class="number" style="color: white;">
                        <?php 
                        // CAMBIO 1: Promedio General (Dividir por 10)
                        echo $stats['promedio'] ? number_format($stats['promedio'] / 10, 1) : 'N/A'; 
                        ?>
                    </p>
                </div>
                <div class="stat-card" style="background: linear-gradient(135deg, var(--success) 0%, #059669 100%); color: white;">
                    <h4 style="color: rgba(255,255,255,0.9);">Materias Aprobadas</h4>
                    <p class="number" style="color: white;"><?php echo $stats['aprobadas']; ?></p>
                </div>
                <div class="stat-card" style="background: linear-gradient(135deg, var(--danger) 0%, #DC2626 100%); color: white;">
                    <h4 style="color: rgba(255,255,255,0.9);">Materias Reprobadas</h4>
                    <p class="number" style="color: white;"><?php echo $stats['reprobadas']; ?></p>
                </div>
                <div class="stat-card" style="background: linear-gradient(135deg, var(--turquesa) 0%, var(--turquesa-light) 100%); color: white;">
                    <h4 style="color: rgba(255,255,255,0.9);">Eficiencia</h4>
                    <p class="number" style="color: white;">
                        <?php 
                        $eficiencia = $stats['total_materias'] > 0 ? ($stats['aprobadas'] / $stats['total_materias']) * 100 : 0;
                        echo round($eficiencia); 
                        ?>%
                    </p>
                </div>
            </div>

            <!-- Gráfica de Tendencia -->
            <div class="card">
                <h3>📊 Tendencia de Calificaciones</h3>
                <canvas id="graficoTendencia" style="max-height: 300px;"></canvas>
            </div>

            <!-- Progreso por Categorías -->
            <div class="card">
                <h3>📚 Progreso por Área de Conocimiento</h3>
                <div style="display: grid; gap: 16px;">
                    <?php while ($cat = $categorias->fetch_assoc()): 
                        $porcentaje_cat = $cat['total'] > 0 ? ($cat['aprobadas'] / $cat['total']) * 100 : 0;
                        $color = ['Matemáticas' => 'var(--azul)', 'Programación' => 'var(--turquesa)', 'Idiomas' => 'var(--success)', 'Física' => 'var(--warning)', 'Otras' => 'var(--gris-oscuro)'][$cat['categoria']];
                    ?>
                    <div style="padding: 20px; background: var(--gris); border-radius: 12px; border-left: 4px solid <?php echo $color; ?>;">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px;">
                            <div>
                                <strong style="font-size: 18px; color: var(--azul-oscuro);">
                                    <?php echo $cat['categoria']; ?>
                                </strong>
                                <p style="margin: 4px 0 0 0; color: var(--gris-oscuro);">
                                    <?php echo $cat['aprobadas']; ?> de <?php echo $cat['total']; ?> materias completadas
                                </p>
                            </div>
                            <div style="text-align: right;">
                                <div style="font-size: 32px; font-weight: 700;" style="color: <?php echo $color; ?>">
                                    <?php echo round($porcentaje_cat); ?>%
                                </div>
                            </div>
                        </div>
                        <div style="height: 12px; background: #E5E7EB; border-radius: 6px; overflow: hidden;">
                            <div style="height: 100%; width: <?php echo round($porcentaje_cat); ?>%; background: <?php echo $color; ?>; transition: width 1.5s ease;"></div>
                        </div>
                    </div>
                    <?php endwhile; ?>
                </div>
            </div>

            <!-- Evolución Anual -->
            <div class="card">
                <h3>📅 Evolución por Año</h3>
                <canvas id="graficoAnual" style="max-height: 300px;"></canvas>
            </div>

            <!-- Recomendaciones -->
            <div class="card">
                <h3>💡 Recomendaciones Personalizadas</h3>
                <div style="display: grid; gap: 12px;">
                    <?php 
                    // CAMBIO 2: Condicionales de Recomendación (Dividir por 10)
                    $promedio_escala_10 = $stats['promedio'] / 10;
                    ?>
                    
                    <?php if ($promedio_escala_10 < 7.0): ?>
                    <div class="alert danger">
                        <strong>⚠️ Atención:</strong> Tu promedio está por debajo de 7.0. 
                        Considera solicitar asesorías o tutorías para mejorar tu rendimiento.
                    </div>
                    <?php elseif ($promedio_escala_10 >= 9.0): ?>
                    <div class="alert success">
                        <strong>🏆 ¡Excelente!</strong> Mantienes un promedio sobresaliente. 
                        ¡Sigue así!
                    </div>
                    <?php endif; ?>

                    <?php if ($stats['reprobadas'] > 0): ?>
                    <div class="alert warning">
                        <strong>📌 Nota:</strong> Tienes <?php echo $stats['reprobadas']; ?> materia(s) reprobada(s). 
                        Consulta con tu tutor sobre opciones de recurse.
                    </div>
                    <?php endif; ?>

                    <?php if ($porcentaje_carrera > 75): ?>
                    <div class="alert info" style="background: #DBEAFE; border-left-color: var(--azul);">
                        <strong>🎓 ¡Estás cerca!</strong> Has completado más del 75% de tu carrera. 
                        Comienza a planificar tu proyecto final o tesis.
                    </div>
                    <?php endif; ?>

                    <?php if ($stats['cursando'] == 0): ?>
                    <div class="alert warning">
                        <strong>📚 Recordatorio:</strong> No tienes materias inscritas actualmente. 
                        Contacta a tu tutor para planificar tu próximo semestre.
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script src="../../assets/js/main.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        // Gráfico de Tendencia
        const ctxTendencia = document.getElementById('graficoTendencia');
        new Chart(ctxTendencia, {
            type: 'line',
            data: {
                labels: [<?php 
                    $tendencia->data_seek(0);
                    $labels = [];
                    while ($t = $tendencia->fetch_assoc()) {
                        $labels[] = "'" . $t['codigo'] . "'";
                    }
                    echo implode(',', array_reverse($labels));
                ?>],
                datasets: [{
                    label: 'Calificaciones',
                    data: [<?php 
                        $tendencia->data_seek(0);
                        $data = [];
                        while ($t = $tendencia->fetch_assoc()) {
                            // CAMBIO 3: Datos del Gráfico de Tendencia (Dividir por 10)
                            $data[] = $t['calificacion'] / 10;
                        }
                        echo implode(',', array_reverse($data));
                    ?>],
                    borderColor: 'rgb(139, 92, 246)',
                    backgroundColor: 'rgba(139, 92, 246, 0.1)',
                    tension: 0.4,
                    fill: true,
                    pointRadius: 6,
                    pointHoverRadius: 8
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        max: 10, // CAMBIO 4: Eje Y del Gráfico de Tendencia (Máximo a 10)
                        ticks: { stepSize: 1 } // Paso ajustado a 1 para 0-10
                    }
                }
            }
        });

        // Gráfico Anual
        const ctxAnual = document.getElementById('graficoAnual');
        new Chart(ctxAnual, {
            type: 'bar',
            data: {
                labels: [<?php 
                    $progreso_anual->data_seek(0);
                    $labels_anual = [];
                    while ($p = $progreso_anual->fetch_assoc()) {
                        $labels_anual[] = "'" . $p['anio'] . "'";
                    }
                    echo implode(',', $labels_anual);
                ?>],
                datasets: [
                    {
                        label: 'Materias Cursadas',
                        data: [<?php 
                            $progreso_anual->data_seek(0);
                            $data_materias = [];
                            while ($p = $progreso_anual->fetch_assoc()) {
                                $data_materias[] = $p['materias'];
                            }
                            echo implode(',', $data_materias);
                        ?>],
                        backgroundColor: 'rgba(14, 92, 173, 0.8)'
                    },
                    {
                        label: 'Promedio',
                        data: [<?php 
                            $progreso_anual->data_seek(0);
                            $data_promedio = [];
                            while ($p = $progreso_anual->fetch_assoc()) {
                                // CAMBIO 5: Datos del Promedio Anual (Dividir por 10)
                                $data_promedio[] = ($p['promedio'] ?: 0) / 10;
                            }
                            echo implode(',', $data_promedio);
                        ?>],
                        backgroundColor: 'rgba(31, 181, 173, 0.8)',
                        yAxisID: 'y1'
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        type: 'linear',
                        position: 'left',
                        beginAtZero: true
                    },
                    y1: {
                        type: 'linear',
                        position: 'right',
                        beginAtZero: true,
                        max: 10, // CAMBIO 6: Eje Y del Gráfico Anual (Máximo a 10)
                        ticks: { stepSize: 1 }, // Paso ajustado a 1 para 0-10
                        grid: { drawOnChartArea: false }
                    }
                }
            }
        });
    </script>
</body>
</html>