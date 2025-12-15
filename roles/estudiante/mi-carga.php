<?php
session_start();
if (!isset($_SESSION['id']) || $_SESSION['rol'] != 'estudiante') {
    header("Location: ../../index.php");
    exit();
}
include "../../config/conexion.php";

$id_estudiante = $_SESSION['id'];

// Obtener información del estudiante
$sql_estudiante = "SELECT * FROM usuarios WHERE id = ?";
$stmt = $conn->prepare($sql_estudiante);
$stmt->bind_param("i", $id_estudiante);
$stmt->execute();
$estudiante = $stmt->get_result()->fetch_assoc();

// Obtener carga académica completa con detalles
$sql_carga = "SELECT ca.*, 
              m.nombre as materia_nombre, 
              m.codigo, 
              m.creditos,
              GROUP_CONCAT(CONCAT(dc.dia_semana, '|', dc.hora_inicio, '-', dc.hora_fin, '|', dc.salon, '|', dc.profesor) SEPARATOR ';;') as horarios
              FROM cargas_academicas ca 
              JOIN materias m ON ca.id_materia = m.id 
              LEFT JOIN detalle_carga dc ON ca.id = dc.id_carga
              WHERE ca.id_estudiante = ?
              GROUP BY ca.id
              ORDER BY ca.estado, m.nombre";
$stmt = $conn->prepare($sql_carga);
$stmt->bind_param("i", $id_estudiante);
$stmt->execute();
$result = $stmt->get_result();

// Calcular estadísticas
$total_creditos = 0;
$creditos_aprobados = 0;
$total_materias = 0;
$materias_cursando = 0;
$materias_aprobadas = 0;
$suma_calificaciones = 0;
$count_calificaciones = 0;

$materias_data = [];
while ($row = $result->fetch_assoc()) {
    $materias_data[] = $row;
    $total_materias++;
    $total_creditos += $row['creditos'];
    
    if ($row['estado'] == 'Aprobado') {
        $creditos_aprobados += $row['creditos'];
        $materias_aprobadas++;
        if ($row['calificacion']) {
            $suma_calificaciones += $row['calificacion'];
            $count_calificaciones++;
        }
    } elseif ($row['estado'] == 'Cursando') {
        $materias_cursando++;
    }
}

$promedio_general = $count_calificaciones > 0 ? $suma_calificaciones / $count_calificaciones : 0;
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mi Carga Académica | Kardata</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
    <style>
        .materia-card {
            background: var(--blanco);
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 20px;
            border-left: 4px solid var(--azul);
            transition: var(--transition);
            box-shadow: var(--shadow-sm);
        }
        .materia-card:hover {
            transform: translateX(8px);
            box-shadow: var(--shadow-md);
        }
        .materia-card.aprobado {
            border-left-color: var(--success);
        }
        .materia-card.rechazado {
            border-left-color: var(--danger);
        }
        .horario-item {
            background: var(--gris);
            padding: 8px 12px;
            border-radius: 8px;
            margin: 4px 0;
            font-size: 13px;
        }
    </style>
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
            <a href="mi-carga.php" class="active">📚 Mi Carga Académica</a>
            <a href="calificaciones.php">📊 Calificaciones</a>
            <a href="horario.php">📅 Mi Horario</a>
        </div>

        <div class="main">
            <div class="stats-grid">
                <div class="stat-card">
                    <h4>Total Créditos</h4>
                    <p class="number" id="countCreditos"><?php echo $total_creditos; ?></p>
                </div>
                <div class="stat-card">
                    <h4>Créditos Aprobados</h4>
                    <p class="number" style="color: var(--success);" id="countAprobados"><?php echo $creditos_aprobados; ?></p>
                </div>
                <div class="stat-card">
                    <h4>Materias Cursando</h4>
                    <p class="number" style="color: var(--azul);" id="countCursando"><?php echo $materias_cursando; ?></p>
                </div>
                <div class="stat-card">
                    <h4>Promedio General</h4>
                    <p class="number" style="color: var(--turquesa);" id="countPromedio">
                        <?php 
                        // CAMBIO 1: Promedio General (Dividir por 10)
                        echo $promedio_general > 0 ? number_format($promedio_general / 10, 1) : 'N/A'; 
                        ?>
                    </p>
                </div>
            </div>

            <!-- Progreso visual -->
            <div class="card">
                <h3>Mi Progreso Académico</h3>
                <div style="display: flex; align-items: center; gap: 24px;">
                    <div style="flex: 1;">
                        <div style="margin-bottom: 16px;">
                            <div style="display: flex; justify-content: space-between; margin-bottom: 8px;">
                                <span style="font-weight: 600;">Créditos Completados</span>
                                <span style="font-weight: 700; color: var(--azul);">
                                    <?php echo $creditos_aprobados; ?> / <?php echo $total_creditos; ?>
                                </span>
                            </div>
                            <div style="height: 24px; background: var(--gris); border-radius: 12px; overflow: hidden;">
                                <div style="height: 100%; background: linear-gradient(90deg, var(--azul) 0%, var(--turquesa) 100%); width: <?php echo $total_creditos > 0 ? ($creditos_aprobados / $total_creditos * 100) : 0; ?>%; transition: width 2s ease;"></div>
                            </div>
                        </div>
                        <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 16px; margin-top: 20px;">
                            <div style="text-align: center; padding: 16px; background: var(--gris); border-radius: 8px;">
                                <div style="font-size: 28px; font-weight: 700; color: var(--azul);"><?php echo $total_materias; ?></div>
                                <small style="color: var(--gris-oscuro);">Total Materias</small>
                            </div>
                            <div style="text-align: center; padding: 16px; background: var(--gris); border-radius: 8px;">
                                <div style="font-size: 28px; font-weight: 700; color: var(--success);"><?php echo $materias_aprobadas; ?></div>
                                <small style="color: var(--gris-oscuro);">Aprobadas</small>
                            </div>
                            <div style="text-align: center; padding: 16px; background: var(--gris); border-radius: 8px;">
                                <div style="font-size: 28px; font-weight: 700; color: var(--warning);"><?php echo $materias_cursando; ?></div>
                                <small style="color: var(--gris-oscuro);">Cursando</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Listado de materias -->
            <div class="card">
                <h3>Mis Materias Inscritas</h3>
                <?php if (count($materias_data) > 0): ?>
                    <?php foreach ($materias_data as $materia): ?>
                        <div class="materia-card <?php echo strtolower($materia['estado']); ?>">
                            <div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 12px;">
                                <div>
                                    <div style="display: flex; align-items: center; gap: 12px;">
                                        <h4 style="margin: 0; color: var(--azul-oscuro); font-size: 18px;">
                                            <?php echo htmlspecialchars($materia['codigo']); ?>
                                        </h4>
                                        <?php
                                        $badge_class = 'warning';
                                        if ($materia['estado'] == 'Aprobado') $badge_class = 'success';
                                        elseif ($materia['estado'] == 'Rechazado') $badge_class = 'danger';
                                        ?>
                                        <span class="badge <?php echo $badge_class; ?>">
                                            <?php echo htmlspecialchars($materia['estado']); ?>
                                        </span>
                                    </div>
                                    <p style="margin: 8px 0 0 0; color: var(--gris-oscuro); font-size: 16px;">
                                        <?php echo htmlspecialchars($materia['materia_nombre']); ?>
                                    </p>
                                </div>
                                <div style="text-align: right;">
                                   <?php if ($materia['calificacion']): ?>
    <div style="font-size: 32px; font-weight: 700; color: <?php 
        // CAMBIO 2: Condicional de Color (Dividir por 10 y usar 7.0)
        echo $materia['calificacion'] >= 70 ? 'var(--success)' : 'var(--danger)'; 
    ?>;">
        <?php 
        // CAMBIO 3: Calificación por Materia (Dividir por 10)
        echo number_format($materia['calificacion'] / 10, 1); 
        ?>
    </div>
    <small style="color: var(--gris-oscuro);">Calificación</small>
<?php else: ?>
    <div style="font-size: 16px; color: var(--gris-oscuro);">Sin calificación</div>
<?php endif; ?>
</div> <!-- cierre del div de text-align:right -->
</div> <!-- cierre del div de materia-card -->
<?php endforeach; ?>
<?php else: ?>
    <p style="text-align: center; color: var(--gris-oscuro); padding: 40px;">No tienes materias inscritas actualmente.</p>
<?php endif; ?>
</div> <!-- cierre del div.card -->
</div> <!-- cierre del div.main -->
</div> <!-- cierre del div.container -->

<script src="../../assets/js/main.js"></script>
</body>
</html>