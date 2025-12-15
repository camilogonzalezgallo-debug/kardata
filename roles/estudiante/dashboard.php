<?php
session_start();
if (!isset($_SESSION['id']) || $_SESSION['rol'] != 'estudiante') {
    header("Location: ../../index.php");
    exit();
}
include "../../config/conexion.php";

$id_estudiante = $_SESSION['id'];

// Información del estudiante
// Información del estudiante
$sql = "SELECT * FROM usuarios WHERE id = ?";
$stmt1 = $conn->prepare($sql);
$stmt1->bind_param("i", $id_estudiante);
$stmt1->execute();
$estudiante = $stmt1->get_result()->fetch_assoc();

// Estadísticas del estudiante
// Estadísticas del estudiante
$sql_stats = "SELECT 
              COUNT(*) as total_materias,
              SUM(CASE WHEN estado = 'Cursando' THEN 1 ELSE 0 END) as cursando,
              SUM(CASE WHEN estado = 'Aprobado' THEN 1 ELSE 0 END) as aprobadas,
              SUM(CASE WHEN estado = 'Aprobado' THEN m.creditos ELSE 0 END) as creditos_aprobados,
              AVG(CASE WHEN estado = 'Aprobado' AND calificacion IS NOT NULL THEN calificacion/10 END) as promedio
              FROM cargas_academicas ca
              JOIN materias m ON ca.id_materia = m.id
              WHERE ca.id_estudiante = ?";

$stmt2 = $conn->prepare($sql_stats);
$stmt2->bind_param("i", $id_estudiante);
$stmt2->execute();
$stats = $stmt2->get_result()->fetch_assoc();

// Materias actuales
$sql_materias = "SELECT ca.*, m.nombre, m.codigo, m.creditos
                 FROM cargas_academicas ca
                 JOIN materias m ON ca.id_materia = m.id
                 WHERE ca.id_estudiante = ? AND ca.estado = 'Cursando'
                 ORDER BY m.nombre
                 LIMIT 4";
$stmt3 = $conn->prepare($sql_materias);
$stmt3->bind_param("i", $id_estudiante);
$stmt3->execute();
$materias_actuales = $stmt3->get_result();

// Tutor asignado
$sql_tutor = "SELECT u.nombre, u.correo 
              FROM usuarios u
              JOIN tutor_estudiante te ON u.id = te.id_tutor
              WHERE te.id_estudiante = ? AND te.activa = 1
              LIMIT 1";
$stmt4 = $conn->prepare($sql_tutor);
$stmt4->bind_param("i", $id_estudiante);
$stmt4->execute();
$tutor = $stmt4->get_result()->fetch_assoc();

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mi Dashboard | Kardata</title>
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
            <a href="dashboard.php" class="active">📊 Inicio</a>
            <a href="mi-carga.php">📚 Mi Carga Académica</a>
            <a href="reporte.php">📄 Generar Reporte</a>
            <a href="#">📅 Horario</a>
            <a href="#">📈 Progreso</a>
        </div>

        <div class="main">
            <div class="card" style="background: linear-gradient(135deg, var(--azul-oscuro) 0%, var(--azul) 50%, var(--turquesa) 100%); color: white; margin-bottom: 32px;">
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <div>
                        <h2 style="margin: 0 0 8px 0; color: white;">
                            ¡Bienvenido, <?php echo htmlspecialchars(explode(' ', $estudiante['nombre'])[0]); ?>! 👋
                        </h2>
                        <p style="margin: 0; opacity: 0.9;">
                            <?php echo htmlspecialchars($estudiante['correo']); ?>
                        </p>
                    </div>
                    <div style="text-align: right;">
                        <div style="font-size: 48px; font-weight: 700;">
                            <?php echo $stats['promedio'] ? number_format($stats['promedio'], 1) : 'N/A'; ?>
                        </div>
                        <small style="opacity: 0.9;">Promedio General</small>
                    </div>
                </div>
            </div>

            <div class="stats-grid">
                <div class="stat-card">
                    <h4>Materias Totales</h4>
                    <p class="number" id="countTotal">0</p>
                </div>
                <div class="stat-card">
                    <h4>Cursando Ahora</h4>
                    <p class="number" style="color: var(--azul);" id="countCursando">0</p>
                </div>
                <div class="stat-card">
                    <h4>Aprobadas</h4>
                    <p class="number" style="color: var(--success);" id="countAprobadas">0</p>
                </div>
                <div class="stat-card">
                    <h4>Créditos Acumulados</h4>
                    <p class="number" style="color: var(--turquesa);" id="countCreditos">0</p>
                </div>
            </div>

            <?php if ($tutor): ?>
            <div class="alert success" style="display: flex; align-items: center; gap: 16px;">
                <div style="font-size: 32px;">👨‍🏫</div>
                <div>
                    <strong>Tu Tutor Asignado:</strong><br>
                    <?php echo htmlspecialchars($tutor['nombre']); ?> - 
                    <a href="mailto:<?php echo htmlspecialchars($tutor['correo']); ?>" style="color: var(--azul);">
                        <?php echo htmlspecialchars($tutor['correo']); ?>
                    </a>
                </div>
            </div>

            <?php endif; ?>

            <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 24px;">
                <div class="card">
                    <h3>Mis Materias Actuales</h3>
                    <?php if ($materias_actuales && $materias_actuales->num_rows > 0): ?>
                    <div style="display: grid; gap: 16px;">
                        <?php while ($materia = $materias_actuales->fetch_assoc()): ?>
                        <div style="padding: 16px; background: var(--gris); border-radius: 12px; border-left: 4px solid var(--azul); transition: var(--transition);" onmouseover="this.style.transform='translateX(8px)'" onmouseout="this.style.transform='translateX(0)'">
                            <div style="display: flex; justify-content: space-between; align-items: center;">
                                <div>
                                    <strong style="font-size: 16px; color: var(--azul-oscuro);">
                                        <?php echo htmlspecialchars($materia['codigo']); ?>
                                    </strong>
                                    <p style="margin: 4px 0 0 0; color: var(--gris-oscuro);">
                                        <?php echo htmlspecialchars($materia['nombre']); ?>
                                    </p>
                                </div>
                                <span class="badge success">
                                    <?php echo $materia['creditos']; ?> créditos
                                </span>
                            </div>
                        </div>
                        <?php endwhile; ?>
                    </div>
                    <a href="mi-carga.php" class="btn" style="margin-top: 16px; display: block; text-align: center;">
                        Ver Todas Mis Materias →
                    </a>
                    <?php else: ?>
                    <div style="text-align: center; padding: 60px;">
                        <div style="font-size: 64px; margin-bottom: 16px;">📚</div>
                        <p style="color: var(--gris-oscuro); font-size: 18px;">
                            No tienes materias inscritas
                        </p>
                        <p style="color: var(--gris-oscuro);">
                            Contacta a tu tutor para inscribir materias
                        </p>
                    </div>
                    <?php endif; ?>
                </div>

                <div class="card">
                    <h3>Mi Progreso</h3>
                    <div style="text-align: center; padding: 20px;">
                        <div style="position: relative; width: 150px; height: 150px; margin: 0 auto;">
                            <svg width="150" height="150" style="transform: rotate(-90deg);">
                                <circle cx="75" cy="75" r="60" fill="none" stroke="#E5E7EB" stroke-width="12"></circle>
                                <circle cx="75" cy="75" r="60" fill="none" 
                                        stroke="url(#gradient)" stroke-width="12" 
                                        stroke-dasharray="377" 
                                        stroke-dashoffset="<?php echo 377 - (377 * ($stats['aprobadas'] ?: 0) / max($stats['total_materias'], 1)); ?>"
                                        style="transition: stroke-dashoffset 2s ease;">
                                </circle>
                                <defs>
                                    <linearGradient id="gradient" x1="0%" y1="0%" x2="100%" y2="100%">
                                        <stop offset="0%" style="stop-color:var(--azul);stop-opacity:1" />
                                        <stop offset="100%" style="stop-color:var(--turquesa);stop-opacity:1" />
                                    </linearGradient>
                                </defs>
                            </svg>
                            <div style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%);">
                                <div style="font-size: 32px; font-weight: 700; color: var(--azul-oscuro);">
                                    <?php echo $stats['total_materias'] > 0 ? round(($stats['aprobadas'] / $stats['total_materias']) * 100) : 0; ?>%
                                </div>
                                <small style="color: var(--gris-oscuro);">Completado</small>
                            </div>
                        </div>
                        <div style="margin-top: 24px; text-align: left;">
                            <div style="padding: 12px; background: var(--gris); border-radius: 8px; margin-bottom: 8px;">
                                <strong>Total:</strong> <?php echo $stats['total_materias']; ?> materias
                            </div>
                            <div style="padding: 12px; background: var(--gris); border-radius: 8px;">
                                <strong>Aprobadas:</strong> <?php echo $stats['aprobadas']; ?> materias
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card" style="margin-top: 24px;">
                <h3>Acceso Rápido</h3>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 16px;">
                    <a href="mi-carga.php" class="btn" style="text-align: center; padding: 16px;">
                        📚 Mi Carga Completa
                    </a>
                    <a href="reporte.php" class="btn alt" style="text-align: center; padding: 16px;">
                        📄 Generar Reporte PDF
                    </a>
                    <a href="#" class="btn secondary" style="text-align: center; padding: 16px;">
                        📅 Mi Horario
                    </a>
                    <a href="#" class="btn" style="text-align: center; padding: 16px; background: linear-gradient(135deg, var(--success) 0%, #059669 100%);">
                        📈 Análisis de Progreso
                    </a>
                </div>
            </div>
        </div>
    </div>

    <script src="../../assets/js/main.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            animateCounter(document.getElementById('countTotal'), <?php echo $stats['total_materias']; ?>);
            animateCounter(document.getElementById('countCursando'), <?php echo $stats['cursando']; ?>);
            animateCounter(document.getElementById('countAprobadas'), <?php echo $stats['aprobadas']; ?>);
            animateCounter(document.getElementById('countCreditos'), <?php echo $stats['creditos_aprobados']; ?>);
        });
    </script>
</body>
</html>