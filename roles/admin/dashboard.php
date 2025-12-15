<?php
session_start();
if (!isset($_SESSION['id']) || $_SESSION['rol'] != 'admin') {
    header("Location: ../../index.php");
    exit();
}
include "../../config/conexion.php";

// Obtener estadísticas generales
$stats = [];

// Total estudiantes
$result = $conn->query("SELECT COUNT(*) as total FROM usuarios WHERE rol = 'estudiante'");
$stats['estudiantes'] = $result->fetch_assoc()['total'];

// Total tutores
$result = $conn->query("SELECT COUNT(*) as total FROM usuarios WHERE rol = 'tutor'");
$stats['tutores'] = $result->fetch_assoc()['total'];

// Total materias
$result = $conn->query("SELECT COUNT(*) as total FROM materias WHERE activa = 1");
$stats['materias'] = $result->fetch_assoc()['total'];

// Propuestas pendientes
$result = $conn->query("SELECT COUNT(*) as total FROM propuestas_cambio WHERE estado = 'pendiente'");
$stats['propuestas_pendientes'] = $result->fetch_assoc()['total'];

// Total cargas
$result = $conn->query("SELECT COUNT(*) as total FROM cargas_academicas");
$stats['cargas'] = $result->fetch_assoc()['total'];

// Estudiantes activos (con al menos una materia)
$result = $conn->query("SELECT COUNT(DISTINCT id_estudiante) as total FROM cargas_academicas WHERE estado = 'Cursando'");
$stats['estudiantes_activos'] = $result->fetch_assoc()['total'];

// Actividad reciente
$sql_actividad = "SELECT 'carga' as tipo, e.nombre as usuario, m.nombre as detalle, ca.fecha_inscripcion as fecha
                  FROM cargas_academicas ca
                  JOIN usuarios e ON ca.id_estudiante = e.id
                  JOIN materias m ON ca.id_materia = m.id
                  ORDER BY ca.fecha_inscripcion DESC
                  LIMIT 5";
$actividad_reciente = $conn->query($sql_actividad);

// Top estudiantes (ahora en escala de 0–10)
$sql_top = "SELECT u.nombre, 
            AVG(ca.calificacion/10) as promedio,
            COUNT(DISTINCT ca.id) as materias
            FROM usuarios u
            JOIN cargas_academicas ca ON u.id = ca.id_estudiante
            WHERE ca.estado = 'Aprobado' AND ca.calificacion IS NOT NULL
            GROUP BY u.id
            HAVING promedio >= 9
            ORDER BY promedio DESC
            LIMIT 5";
$top_estudiantes = $conn->query($sql_top);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin | Kardata</title>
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
            <a href="dashboard.php" class="active">📊 Inicio</a>
            <a href="estudiantes.php">👨‍🎓 Estudiantes</a>
            <a href="tutores.php">👨‍🏫 Tutores</a>
            <a href="materias.php">📚 Materias</a>
            <a href="cargas.php">📋 Validar Cargas</a>
            <a href="calificaciones.php">📝 Calificaciones</a>
        </div>

        <div class="main">
            <div style="margin-bottom: 32px;">
                <h2 style="margin: 0 0 8px 0; color: var(--azul-oscuro);">
                    Panel de Control
                </h2>
                <p style="color: var(--gris-oscuro); margin: 0;">
                    Bienvenido al sistema de gestión de cargas académicas
                </p>
            </div>

            <div class="stats-grid" style="grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));">
                <div class="stat-card" style="background: linear-gradient(135deg, var(--azul) 0%, var(--azul-light) 100%); color: white;">
                    <h4 style="color: rgba(255,255,255,0.9);">Total Estudiantes</h4>
                    <p class="number" style="color: white;" id="countEstudiantes">0</p>
                </div>
                <div class="stat-card" style="background: linear-gradient(135deg, var(--turquesa) 0%, var(--turquesa-light) 100%); color: white;">
                    <h4 style="color: rgba(255,255,255,0.9);">Total Tutores</h4>
                    <p class="number" style="color: white;" id="countTutores">0</p>
                </div>
                <div class="stat-card" style="background: linear-gradient(135deg, var(--success) 0%, #059669 100%); color: white;">
                    <h4 style="color: rgba(255,255,255,0.9);">Materias Activas</h4>
                    <p class="number" style="color: white;" id="countMaterias">0</p>
                </div>
                <div class="stat-card" style="background: linear-gradient(135deg, var(--warning) 0%, #D97706 100%); color: white;">
                    <h4 style="color: rgba(255,255,255,0.9);">Propuestas Pendientes</h4>
                    <p class="number" style="color: white;" id="countPropuestas">0</p>
                </div>
                <div class="stat-card">
                    <h4>Total Cargas</h4>
                    <p class="number" id="countCargas">0</p>
                </div>
                <div class="stat-card">
                    <h4>Estudiantes Activos</h4>
                    <p class="number" id="countActivos">0</p>
                </div>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 24px; margin-top: 24px;">
                <div class="card">
                    <h3>Actividad Reciente</h3>
                    <?php if ($actividad_reciente->num_rows > 0): ?>
                    <div style="max-height: 350px; overflow-y: auto;">
                        <?php while ($act = $actividad_reciente->fetch_assoc()): ?>
                        <div style="padding: 12px; border-bottom: 1px solid #E5E7EB; display: flex; align-items: center; gap: 12px;">
                            <div style="width: 40px; height: 40px; border-radius: 50%; background: linear-gradient(135deg, var(--azul) 0%, var(--turquesa) 100%); display: flex; align-items: center; justify-content: center; color: white; font-weight: 700;">
                                📚
                            </div>
                            <div style="flex: 1;">
                                <strong><?php echo htmlspecialchars($act['usuario']); ?></strong>
                                <p style="margin: 4px 0 0 0; font-size: 13px; color: var(--gris-oscuro);">
                                    Se inscribió en: <?php echo htmlspecialchars($act['detalle']); ?>
                                </p>
                                <small style="color: var(--gris-oscuro);">
                                    <?php echo date('d/m/Y H:i', strtotime($act['fecha'])); ?>
                                </small>
                            </div>
                        </div>
                        <?php endwhile; ?>
                    </div>
                    <?php else: ?>
                    <p style="text-align: center; color: var(--gris-oscuro); padding: 40px;">
                        Sin actividad reciente
                    </p>
                    <?php endif; ?>
                </div>

                <div class="card">
                    <h3>🏆 Top Estudiantes</h3>
                    <?php if ($top_estudiantes->num_rows > 0): ?>
                    <div style="max-height: 350px; overflow-y: auto;">
                        <?php 
                        $posicion = 1;
                        while ($top = $top_estudiantes->fetch_assoc()): 
                            $medal = ['🥇', '🥈', '🥉'][$posicion - 1] ?? '🏅';
                        ?>
                        <div style="padding: 12px; border-bottom: 1px solid #E5E7EB; display: flex; align-items: center; gap: 12px;">
                            <div style="font-size: 32px;"><?php echo $medal; ?></div>
                            <div style="flex: 1;">
                                <strong><?php echo htmlspecialchars($top['nombre']); ?></strong>
                                <p style="margin: 4px 0 0 0; font-size: 13px;">
                                    <span style="color: var(--success); font-weight: 600;">
                                        Promedio: <?php echo number_format($top['promedio'], 1); ?>
                                    </span>
                                    <span style="color: var(--gris-oscuro); margin-left: 12px;">
                                        <?php echo $top['materias']; ?> materias
                                    </span>
                                </p>
                            </div>
                        </div>
                        <?php 
                        $posicion++;
                        endwhile; 
                        ?>
                    </div>
                    <?php else: ?>
                    <p style="text-align: center; color: var(--gris-oscuro); padding: 40px;">
                        Sin datos de calificaciones
                    </p>
                    <?php endif; ?>
                </div>
            </div>

            <div class="card" style="margin-top: 24px;">
                <h3>Acceso Rápido</h3>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 16px;">
                    <a href="estudiantes.php" class="btn" style="text-align: center; padding: 16px;">
                        👨‍🎓 Gestionar Estudiantes
                    </a>
                    <a href="tutores.php" class="btn alt" style="text-align: center; padding: 16px;">
                        👨‍🏫 Gestionar Tutores
                    </a>
                    <a href="materias.php" class="btn secondary" style="text-align: center; padding: 16px;">
                        📚 Gestionar Materias
                    </a>
                    <a href="cargas.php" class="btn" style="text-align: center; padding: 16px; background: linear-gradient(135deg, var(--warning) 0%, #D97706 100%);">
                        📋 Validar Cargas (<?php echo $stats['propuestas_pendientes']; ?>)
                    </a>
                </div>
            </div>
        </div>
    </div>

    <script src="../../assets/js/main.js"></script>
    <script>
        // Animar contadores
        document.addEventListener('DOMContentLoaded', function() {
            animateCounter(document.getElementById('countEstudiantes'), <?php echo $stats['estudiantes']; ?>);
            animateCounter(document.getElementById('countTutores'), <?php echo $stats['tutores']; ?>);
            animateCounter(document.getElementById('countMaterias'), <?php echo $stats['materias']; ?>);
            animateCounter(document.getElementById('countPropuestas'), <?php echo $stats['propuestas_pendientes']; ?>);
            animateCounter(document.getElementById('countCargas'), <?php echo $stats['cargas']; ?>);
            animateCounter(document.getElementById('countActivos'), <?php echo $stats['estudiantes_activos']; ?>);
        });
    </script>
</body>
</html>