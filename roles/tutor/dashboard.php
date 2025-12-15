<?php
session_start();
if (!isset($_SESSION['id']) || $_SESSION['rol'] != 'tutor') {
    header("Location: ../../index.php");
    exit();
}
include "../../config/conexion.php";

$id_tutor = $_SESSION['id'];

// Información del tutor
$sql = "SELECT * FROM usuarios WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id_tutor);
$stmt->execute();
$tutor = $stmt->get_result()->fetch_assoc();

// Mis estudiantes
$sql_estudiantes = "SELECT u.*, 
                    COUNT(DISTINCT ca.id) as total_materias,
                    AVG(CASE WHEN ca.estado = 'Aprobado' THEN ca.calificacion END) as promedio
                    FROM usuarios u
                    JOIN tutor_estudiante te ON u.id = te.id_estudiante
                    LEFT JOIN cargas_academicas ca ON u.id = ca.id_estudiante
                    WHERE te.id_tutor = ? AND te.activa = 1
                    GROUP BY u.id
                    ORDER BY u.nombre";
$stmt = $conn->prepare($sql_estudiantes);
$stmt->bind_param("i", $id_tutor);
$stmt->execute();
$mis_estudiantes = $stmt->get_result();

// Estadísticas de propuestas
$sql_propuestas = "SELECT 
                   COUNT(*) as total,
                   SUM(CASE WHEN estado = 'pendiente' THEN 1 ELSE 0 END) as pendientes,
                   SUM(CASE WHEN estado = 'aprobada' THEN 1 ELSE 0 END) as aprobadas,
                   SUM(CASE WHEN estado = 'rechazada' THEN 1 ELSE 0 END) as rechazadas
                   FROM propuestas_cambio
                   WHERE id_tutor = ?";
$stmt = $conn->prepare($sql_propuestas);
$stmt->bind_param("i", $id_tutor);
$stmt->execute();
$stats_propuestas = $stmt->get_result()->fetch_assoc();

// Total de estudiantes
$total_estudiantes = $mis_estudiantes->num_rows;

// Propuestas recientes
$sql_recientes = "SELECT pc.*, 
                  e.nombre as estudiante_nombre,
                  m.nombre as materia_nombre,
                  m.codigo
                  FROM propuestas_cambio pc
                  JOIN usuarios e ON pc.id_estudiante = e.id
                  JOIN materias m ON pc.id_materia = m.id
                  WHERE pc.id_tutor = ?
                  ORDER BY pc.fecha_propuesta DESC
                  LIMIT 5";
$stmt = $conn->prepare($sql_recientes);
$stmt->bind_param("i", $id_tutor);
$stmt->execute();
$propuestas_recientes = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Tutor | Kardata</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
</head>
<body>
    <div class="header">
        <div class="logo-box">
            <div class="logo-placeholder">K</div>
            <h1>Kardata - Tutor</h1>
        </div>
        <div>
            <span style="margin-right: 16px;">Hola, <?php echo htmlspecialchars(explode(' ', $tutor['nombre'])[0]); ?></span>
            <a href="../../logout.php" class="btn danger">Salir</a>
        </div>
    </div>

    <div class="container">
        <div class="sidebar">
            <a href="dashboard.php" class="active">📊 Inicio</a>
            <a href="inscribir-materias.php">➕ Inscribir Materias</a>
            <a href="propuestas.php">📋 Propuestas</a>
            <a href="mis-estudiantes.php">👨‍🎓 Mis Estudiantes</a>
        </div>

        <div class="main">
            <div class="card" style="background: linear-gradient(135deg, var(--turquesa) 0%, var(--turquesa-light) 100%); color: white; margin-bottom: 32px;">
                <h2 style="margin: 0 0 8px 0; color: white;">
                    ¡Bienvenido, <?php echo htmlspecialchars(explode(' ', $tutor['nombre'])[0]); ?>! 👋
                </h2>
                <p style="margin: 0; opacity: 0.9;">
                    Panel de gestión de tutoría académica
                </p>
            </div>

            <div class="stats-grid">
                <div class="stat-card">
                    <h4>Mis Estudiantes</h4>
                    <p class="number" id="countEstudiantes">0</p>
                </div>
                <div class="stat-card">
                    <h4>Propuestas Pendientes</h4>
                    <p class="number" style="color: var(--warning);" id="countPendientes">0</p>
                </div>
                <div class="stat-card">
                    <h4>Propuestas Aprobadas</h4>
                    <p class="number" style="color: var(--success);" id="countAprobadas">0</p>
                </div>
                <div class="stat-card">
                    <h4>Total Propuestas</h4>
                    <p class="number" style="color: var(--azul);" id="countTotal">0</p>
                </div>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 24px;">
                <div class="card">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                        <h3 style="margin: 0;">Mis Estudiantes</h3>
                        <span class="badge success"><?php echo $total_estudiantes; ?></span>
                    </div>
                    <?php if ($total_estudiantes > 0): ?>
                    <div style="max-height: 400px; overflow-y: auto;">
                        <?php 
                        $mis_estudiantes->data_seek(0);
                        while ($estudiante = $mis_estudiantes->fetch_assoc()): 
                        ?>
                        <div style="padding: 16px; background: var(--gris); border-radius: 12px; margin-bottom: 12px; transition: var(--transition);" onmouseover="this.style.transform='translateX(8px)'" onmouseout="this.style.transform='translateX(0)'">
                            <div style="display: flex; justify-content: space-between; align-items: center;">
                                <div>
                                    <strong style="font-size: 16px; color: var(--azul-oscuro);">
                                        <?php echo htmlspecialchars($estudiante['nombre']); ?>
                                    </strong>
                                    <p style="margin: 4px 0 0 0; color: var(--gris-oscuro); font-size: 13px;">
                                        <?php echo htmlspecialchars($estudiante['correo']); ?>
                                    </p>
                                </div>
                                <div style="text-align: right;">
                                    <div style="font-weight: 700; color: <?php 
                                        // CAMBIO 1: Condicional de Color (Usar 8.0/7.0 para 0-10)
                                        // Usamos el valor de la BD (0-100) para la comparación
                                        echo $estudiante['promedio'] >= 80 ? 'var(--success)' : 'var(--warning)'; 
                                    ?>">
                                        <?php 
                                        // CAMBIO 2: Promedio (Dividir por 10)
                                        echo $estudiante['promedio'] ? number_format($estudiante['promedio'] / 10, 1) : 'N/A'; 
                                        ?>
                                    </div>
                                    <small style="color: var(--gris-oscuro);">
                                        <?php echo $estudiante['total_materias']; ?> materias
                                    </small>
                                </div>
                            </div>
                        </div>
                        <?php endwhile; ?>
                    </div>
                    <?php else: ?>
                    <div style="text-align: center; padding: 60px;">
                        <div style="font-size: 64px; margin-bottom: 16px;">👨‍🎓</div>
                        <p style="color: var(--gris-oscuro); font-size: 18px;">
                            No tienes estudiantes asignados
                        </p>
                        <p style="color: var(--gris-oscuro);">
                            Contacta al administrador
                        </p>
                    </div>
                    <?php endif; ?>
                </div>

                <div class="card">
                    <h3>Propuestas Recientes</h3>
                    <?php if ($propuestas_recientes->num_rows > 0): ?>
                    <div style="max-height: 400px; overflow-y: auto;">
                        <?php while ($prop = $propuestas_recientes->fetch_assoc()): ?>
                        <div style="padding: 16px; background: var(--gris); border-radius: 12px; margin-bottom: 12px;">
                            <div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 8px;">
                                <div>
                                    <strong style="color: var(--azul-oscuro);">
                                        <?php echo htmlspecialchars($prop['estudiante_nombre']); ?>
                                    </strong>
                                    <p style="margin: 4px 0 0 0; font-size: 13px; color: var(--gris-oscuro);">
                                        <?php echo ucfirst($prop['tipo']); ?>: 
                                        <strong><?php echo htmlspecialchars($prop['codigo']); ?></strong>
                                    </p>
                                </div>
                                <?php
                                $estado_badge = 'warning';
                                if ($prop['estado'] == 'aprobada') $estado_badge = 'success';
                                elseif ($prop['estado'] == 'rechazada') $estado_badge = 'danger';
                                ?>
                                <span class="badge <?php echo $estado_badge; ?>">
                                    <?php echo ucfirst($prop['estado']); ?>
                                </span>
                            </div>
                            <small style="color: var(--gris-oscuro);">
                                <?php echo date('d/m/Y H:i', strtotime($prop['fecha_propuesta'])); ?>
                            </small>
                        </div>
                        <?php endwhile; ?>
                    </div>
                    <a href="propuestas.php" class="btn" style="margin-top: 16px; display: block; text-align: center;">
                        Ver Todas las Propuestas →
                    </a>
                    <?php else: ?>
                    <div style="text-align: center; padding: 60px;">
                        <div style="font-size: 64px; margin-bottom: 16px;">📋</div>
                        <p style="color: var(--gris-oscuro); font-size: 18px;">
                            Sin propuestas aún
                        </p>
                        <a href="propuestas.php" class="btn" style="margin-top: 16px;">
                            Crear Primera Propuesta
                        </a>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="card" style="margin-top: 24px;">
                <h3>Acceso Rápido</h3>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 16px;">
                    <a href="propuestas.php" class="btn" style="text-align: center; padding: 16px;">
                        📋 Gestionar Propuestas
                    </a>
                    <a href="#" class="btn alt" style="text-align: center; padding: 16px;">
                        👨‍🎓 Ver Todos los Estudiantes
                    </a>
                    <a href="#" class="btn secondary" style="text-align: center; padding: 16px;">
                        📊 Reportes de Desempeño
                    </a>
                    <a href="propuestas.php" class="btn" style="text-align: center; padding: 16px; background: linear-gradient(135deg, var(--success) 0%, #059669 100%);">
                        ➕ Nueva Propuesta
                    </a>
                </div>
            </div>
        </div>
    </div>

    <script src="../../assets/js/main.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            animateCounter(document.getElementById('countEstudiantes'), <?php echo $total_estudiantes; ?>);
            animateCounter(document.getElementById('countPendientes'), <?php echo $stats_propuestas['pendientes']; ?>);
            animateCounter(document.getElementById('countAprobadas'), <?php echo $stats_propuestas['aprobadas']; ?>);
            animateCounter(document.getElementById('countTotal'), <?php echo $stats_propuestas['total']; ?>);
        });
    </script>
</body>
</html>