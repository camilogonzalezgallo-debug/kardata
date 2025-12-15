<?php
session_start();
if (!isset($_SESSION['id']) || $_SESSION['rol'] != 'tutor') {
    header("Location: ../../index.php");
    exit();
}
include "../../config/conexion.php";

$id_tutor = $_SESSION['id'];

// Obtener mis estudiantes con estadísticas detalladas (ahora en escala de 0–10)
$sql = "SELECT u.*, 
        COUNT(DISTINCT ca.id) as total_materias,
        SUM(CASE WHEN ca.estado = 'Cursando' THEN 1 ELSE 0 END) as cursando,
        SUM(CASE WHEN ca.estado = 'Aprobado' THEN 1 ELSE 0 END) as aprobadas,
        SUM(CASE WHEN ca.estado = 'Aprobado' THEN m.creditos ELSE 0 END) as creditos,
        AVG(CASE WHEN ca.estado = 'Aprobado' AND ca.calificacion IS NOT NULL THEN ca.calificacion/10 END) as promedio,
        te.fecha_asignacion
        FROM usuarios u
        JOIN tutor_estudiante te ON u.id = te.id_estudiante
        LEFT JOIN cargas_academicas ca ON u.id = ca.id_estudiante
        LEFT JOIN materias m ON ca.id_materia = m.id
        WHERE te.id_tutor = ? AND te.activa = 1
        GROUP BY u.id
        ORDER BY u.nombre";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id_tutor);
$stmt->execute();
$estudiantes = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mis Estudiantes | Kardata</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
</head>
<body>
    <div class="header">
        <div class="logo-box">
            <div class="logo-placeholder">K</div>
            <h1>Kardata - Tutor</h1>
        </div>
        <div>
            <span style="margin-right: 16px;">Hola, Tutor</span>
            <a href="../../logout.php" class="btn danger">Salir</a>
        </div>
    </div>

    <div class="container">
        <div class="sidebar">
            <a href="dashboard.php">📊 Inicio</a>
            <a href="inscribir-materias.php">➕ Inscribir Materias</a>
            <a href="propuestas.php">📋 Propuestas</a>
            <a href="mis-estudiantes.php" class="active">👨‍🎓 Mis Estudiantes</a>
        </div>

        <div class="main">
            <div class="card" style="background: linear-gradient(135deg, var(--turquesa) 0%, var(--turquesa-light) 100%); color: white; margin-bottom: 24px;">
                <h2 style="margin: 0 0 8px 0; color: white;">
                    Mis Estudiantes Asignados
                </h2>
                <p style="margin: 0; opacity: 0.9;">
                    Total: <?php echo $estudiantes->num_rows; ?> estudiantes
                </p>
            </div>

            <?php if ($estudiantes->num_rows > 0): ?>
            <div style="display: grid; gap: 20px;">
                <?php while ($est = $estudiantes->fetch_assoc()): ?>
                <div class="card" style="border-left: 4px solid var(--turquesa);">
                    <div style="display: grid; grid-template-columns: 1fr auto; gap: 24px; align-items: start;">
                        <div>
                            <div style="display: flex; align-items: center; gap: 16px; margin-bottom: 16px;">
                                <div style="width: 60px; height: 60px; border-radius: 50%; background: linear-gradient(135deg, var(--azul) 0%, var(--turquesa) 100%); display: flex; align-items: center; justify-content: center; color: white; font-size: 24px; font-weight: 700;">
                                    <?php echo strtoupper(substr($est['nombre'], 0, 1)); ?>
                                </div>
                                <div>
                                    <h3 style="margin: 0 0 4px 0;">
                                        <?php echo htmlspecialchars($est['nombre']); ?>
                                    </h3>
                                    <p style="margin: 0; color: var(--gris-oscuro);">
                                        <?php echo htmlspecialchars($est['correo']); ?>
                                    </p>
                                    <small style="color: var(--gris-oscuro);">
                                        Asignado desde: <?php echo date('d/m/Y', strtotime($est['fecha_asignacion'])); ?>
                                    </small>
                                </div>
                            </div>

                            <div style="display: grid; grid-template-columns: repeat(5, 1fr); gap: 12px;">
                                <div style="padding: 12px; background: var(--gris); border-radius: 8px; text-align: center;">
                                    <div style="font-size: 20px; font-weight: 700; color: var(--azul-oscuro);">
                                        <?php echo $est['total_materias']; ?>
                                    </div>
                                    <small style="color: var(--gris-oscuro);">Materias</small>
                                </div>
                                <div style="padding: 12px; background: var(--gris); border-radius: 8px; text-align: center;">
                                    <div style="font-size: 20px; font-weight: 700; color: var(--azul);">
                                        <?php echo $est['cursando']; ?>
                                    </div>
                                    <small style="color: var(--gris-oscuro);">Cursando</small>
                                </div>
                                <div style="padding: 12px; background: var(--gris); border-radius: 8px; text-align: center;">
                                    <div style="font-size: 20px; font-weight: 700; color: var(--success);">
                                        <?php echo $est['aprobadas']; ?>
                                    </div>
                                    <small style="color: var(--gris-oscuro);">Aprobadas</small>
                                </div>
                                <div style="padding: 12px; background: var(--gris); border-radius: 8px; text-align: center;">
                                    <div style="font-size: 20px; font-weight: 700; color: var(--turquesa);">
                                        <?php echo $est['creditos']; ?>
                                    </div>
                                    <small style="color: var(--gris-oscuro);">Créditos</small>
                                </div>
                                <div style="padding: 12px; background: var(--gris); border-radius: 8px; text-align: center;">
                                    <div style="font-size: 20px; font-weight: 700; color: <?php echo $est['promedio'] >= 80 ? 'var(--success)' : 'var(--warning)'; ?>">
                                        <?php echo $est['promedio'] ? number_format($est['promedio'], 1) : 'N/A'; ?>
                                    </div>
                                    <small style="color: var(--gris-oscuro);">Promedio</small>
                                </div>
                            </div>
                        </div>

                        <div style="display: flex; flex-direction: column; gap: 8px;">
                            <a href="inscribir-materias.php?estudiante=<?php echo $est['id']; ?>" 
                               class="btn" style="text-align: center; white-space: nowrap;">
                                ➕ Inscribir Materia
                            </a>
                            <button onclick="verDetalleEstudiante(<?php echo $est['id']; ?>)" 
                                    class="btn alt" style="white-space: nowrap;">
                                👁️ Ver Detalle
                            </button>
                            <a href="propuestas.php" class="btn secondary" style="text-align: center; white-space: nowrap;">
                                📋 Nueva Propuesta
                            </a>
                        </div>
                    </div>

                    <!-- Barra de progreso -->
                    <div style="margin-top: 16px; padding-top: 16px; border-top: 1px solid #E5E7EB;">
                        <div style="display: flex; justify-content: space-between; margin-bottom: 8px;">
                            <small style="color: var(--gris-oscuro);">Progreso de Carrera</small>
                            <small style="color: var(--gris-oscuro); font-weight: 600;">
                                <?php 
                                $progreso = $est['total_materias'] > 0 ? ($est['aprobadas'] / $est['total_materias']) * 100 : 0;
                                echo round($progreso);
                                ?>%
                            </small>
                        </div>
                        <div style="height: 8px; background: #E5E7EB; border-radius: 4px; overflow: hidden;">
                            <div style="height: 100%; width: <?php echo round($progreso); ?>%; background: linear-gradient(90deg, var(--success) 0%, var(--turquesa) 100%); transition: width 1s ease;"></div>
                        </div>
                    </div>
                </div>
                <?php endwhile; ?>
            </div>
            <?php else: ?>
            <div class="card">
                <div style="text-align: center; padding: 80px 20px;">
                    <div style="font-size: 96px; margin-bottom: 24px;">👨‍🎓</div>
                    <h3 style="color: var(--azul-oscuro); margin-bottom: 12px;">
                        No tienes estudiantes asignados
                    </h3>
                    <p style="color: var(--gris-oscuro); margin-bottom: 24px;">
                        Contacta al administrador para que te asigne estudiantes
                    </p>
                </div>
            </div>
            <?php endif; ?>

            <!-- Modal Detalle Estudiante -->
            <div id="modalDetalle" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 9999; align-items: center; justify-content: center; overflow-y: auto; padding: 20px;">
                <div class="card" style="width: 900px; max-width: 100%; margin: 40px auto; animation: scaleIn 0.3s ease;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                        <h3 style="margin: 0;">Detalle del Estudiante</h3>
                        <button onclick="cerrarModal()" class="btn danger" style="padding: 8px 16px;">✕</button>
                    </div>
                    <div id="contenidoDetalle">
                        <div class="loading" style="margin: 60px auto;"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="../../assets/js/main.js"></script>
    <script>
        function verDetalleEstudiante(id) {
            document.getElementById('modalDetalle').style.display = 'flex';
            document.getElementById('contenidoDetalle').innerHTML = '<div class="loading" style="margin: 60px auto;"></div>';

            fetch(`get-carga-completa.php?id=${id}`)
                .then(response => response.text())
                .then(html => {
                    document.getElementById('contenidoDetalle').innerHTML = html;
                })
                .catch(error => {
                    document.getElementById('contenidoDetalle').innerHTML = 
                        '<div class="alert danger">Error al cargar información del estudiante</div>';
                });
        }

        function cerrarModal() {
            document.getElementById('modalDetalle').style.display = 'none';
        }

        document.getElementById('modalDetalle').addEventListener('click', function(e) {
            if (e.target === this) cerrarModal();
        });
    </script>
</body>
</html>