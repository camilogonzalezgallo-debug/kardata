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

// Obtener materias en curso con horarios
$sql_horarios = "SELECT ca.*, m.nombre, m.codigo, m.creditos, dc.*
                 FROM cargas_academicas ca
                 JOIN materias m ON ca.id_materia = m.id
                 LEFT JOIN detalle_carga dc ON ca.id = dc.id_carga
                 WHERE ca.id_estudiante = ? AND ca.estado = 'Cursando'
                 ORDER BY 
                   FIELD(dc.dia_semana, 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado'),
                   dc.hora_inicio";
$stmt = $conn->prepare($sql_horarios);
$stmt->bind_param("i", $id_estudiante);
$stmt->execute();
$result = $stmt->get_result();

// Organizar por día (Lunes a Viernes)
$horario_semanal = [
    'Lunes' => [],
    'Martes' => [],
    'Miércoles' => [],
    'Jueves' => [],
    'Viernes' => []
];

$materias_sin_horario = [];
$colores = ['#0E5CAD', '#1FB5AD', '#10B981', '#F59E0B', '#EF4444', '#8B5CF6'];
$color_index = 0;

while ($row = $result->fetch_assoc()) {
    if ($row['dia_semana'] && $row['hora_inicio']) {
        if (!isset($row['color'])) {
            $row['color'] = $colores[$color_index % count($colores)];
            $color_index++;
        }
        $horario_semanal[$row['dia_semana']][] = $row;
    } else {
        $materias_sin_horario[] = $row;
    }
}

// Horas del día (7:00 AM a 2:50 PM - bloques de 50 minutos)
// 7:00-7:50, 7:50-8:40, 8:40-9:30, RECESO, 10:20-11:10, 11:10-12:00, 12:00-12:50, 12:50-13:40, 13:40-14:30
$horas = [
    '07:00', // Bloque 1
    '07:50', // Bloque 2
    '08:40', // Bloque 3
    '09:30', // RECESO (9:30-10:20)
    '10:20', // Bloque 4
    '11:10', // Bloque 5
    '12:00', // Bloque 6
    '12:50', // Bloque 7
    '13:40'  // Bloque 8 (hasta 14:30)
];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mi Horario | Kardata</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
    <style>
        .horario-grid {
            display: grid;
            grid-template-columns: 80px repeat(5, 1fr);
            gap: 1px;
            background: #E5E7EB;
            border-radius: 12px;
            overflow: hidden;
        }
        .horario-cell {
            background: white;
            padding: 8px;
            min-height: 50px;
            position: relative;
        }
        .horario-header {
            background: linear-gradient(135deg, var(--azul-oscuro) 0%, var(--azul) 100%);
            color: white;
            font-weight: 600;
            text-align: center;
            padding: 14px 8px;
            font-size: 14px;
        }
        .horario-hora {
            background: var(--gris);
            font-weight: 600;
            font-size: 11px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--gris-oscuro);
            flex-direction: column;
        }
        .horario-hora small {
            font-size: 9px;
            opacity: 0.7;
            margin-top: 2px;
        }
        .clase-bloque {
            position: absolute;
            left: 4px;
            right: 4px;
            padding: 6px;
            border-radius: 8px;
            color: white;
            font-size: 10px;
            overflow: hidden;
            cursor: pointer;
            transition: transform 0.2s;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            display: flex;
            flex-direction: column;
            justify-content: center;
        }
        .clase-bloque:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.2);
            z-index: 10;
        }
        .clase-nombre {
            font-weight: 700;
            margin-bottom: 3px;
            font-size: 11px;
        }
        .clase-info {
            opacity: 0.9;
            font-size: 9px;
            line-height: 1.3;
        }
        @media print {
            .no-print { display: none !important; }
            .horario-grid { gap: 0; }
        }
    </style>
</head>
<body>
    <div class="header no-print">
        <div class="logo-box">
            <div class="logo-placeholder">K</div>
            <h1>Kardata - Estudiante</h1>
        </div>
        <div>
            <button onclick="window.print()" class="btn">🖨️ Imprimir Horario</button>
            <span style="margin-right: 16px;">Hola, <?php echo htmlspecialchars(explode(' ', $estudiante['nombre'])[0]); ?></span>
            <a href="../../logout.php" class="btn danger">Salir</a>
        </div>
    </div>

    <div class="container">
        <div class="sidebar no-print">
            <a href="dashboard.php">📊 Inicio</a>
            <a href="mi-carga.php">📚 Mi Carga Académica</a>
            <a href="calificaciones.php">📝 Calificaciones</a>
            <a href="horario.php" class="active">📅 Horario</a>
            <a href="progreso.php">📈 Progreso</a>
            <a href="reporte.php">📄 Generar Reporte</a>
        </div>

        <div class="main">
            <div class="card" style="background: linear-gradient(135deg, var(--azul) 0%, var(--turquesa) 100%); color: white; margin-bottom: 24px;">
                <h2 style="margin: 0 0 8px 0; color: white;">
                    📅 Mi Horario de Clases
                </h2>
                <p style="margin: 0; opacity: 0.9;">
                    <?php echo htmlspecialchars($estudiante['nombre']); ?> • 
                    Lunes a Viernes • 7:00 AM - 2:30 PM • Bloques de 50 minutos
                </p>
            </div>

            <div class="card">
                <h3>Horario Semanal</h3>
                <div class="horario-grid">
                    <!-- Encabezado con días -->
                    <div class="horario-cell" style="background: var(--gris);"></div>
                    <?php foreach (array_keys($horario_semanal) as $dia): ?>
                    <div class="horario-header">
                        <?php echo $dia; ?>
                    </div>
                    <?php endforeach; ?>

                    <!-- Filas de horas (bloques de 50 minutos) -->
                    <?php 
                    $hora_fin_map = [
                        '07:00' => '07:50',
                        '07:50' => '08:40',
                        '08:40' => '09:30',
                        '09:30' => '10:20',
                        '10:20' => '11:10',
                        '11:10' => '12:00',
                        '12:00' => '12:50',
                        '12:50' => '13:40',
                        '13:40' => '14:30'
                    ];
                    
                    foreach ($horas as $index => $hora): 
                        $hora_fin_bloque = $hora_fin_map[$hora];
                    ?>
                        <div class="horario-hora">
                            <div><?php echo $hora; ?></div>
                            <small><?php echo $hora_fin_bloque; ?></small>
                        </div>
                        <?php foreach (array_keys($horario_semanal) as $dia): ?>
                        <div class="horario-cell" data-dia="<?php echo $dia; ?>" data-hora="<?php echo $hora; ?>" style="position: relative;">
                            <?php
                            // Buscar clases en esta hora y día
                            foreach ($horario_semanal[$dia] as $idx => $clase) {
                                if ($clase['hora_inicio']) {
                                    $hora_inicio = substr($clase['hora_inicio'], 0, 5);
                                    $hora_fin = substr($clase['hora_fin'], 0, 5);
                                    
                                    if ($hora_inicio == $hora) {
                                        // Calcular duración en bloques de 50 minutos
                                        $inicio_time = strtotime($clase['hora_inicio']);
                                        $fin_time = strtotime($clase['hora_fin']);
                                        $duracion_minutos = ($fin_time - $inicio_time) / 60;
                                        $num_bloques = ceil($duracion_minutos / 50);
                                        
                                        // Altura: cada bloque = 50px + 1px gap
                                        $altura = ($num_bloques * 51) - 1;
                                        
                                        $color = $colores[$idx % count($colores)];
                                        ?>
                                        <div class="clase-bloque" 
                                             style="background: <?php echo $color; ?>; height: <?php echo $altura; ?>px; top: 4px;"
                                             onclick="verDetalleClase('<?php echo htmlspecialchars($clase['nombre']); ?>', '<?php echo $clase['codigo']; ?>', '<?php echo $hora_inicio; ?>', '<?php echo $hora_fin; ?>', '<?php echo $clase['salon'] ?: 'Por asignar'; ?>', '<?php echo $clase['profesor'] ?: 'Por asignar'; ?>')">
                                            <div class="clase-nombre"><?php echo htmlspecialchars($clase['codigo']); ?></div>
                                            <div class="clase-info">
                                                <?php echo $hora_inicio; ?> - <?php echo $hora_fin; ?><br>
                                                <?php if ($clase['salon']): ?>
                                                    📍 <?php echo $clase['salon']; ?>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                        <?php
                                    }
                                }
                            }
                            ?>
                        </div>
                        <?php endforeach; ?>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Resumen de Materias -->
            <div class="card">
                <h3>Materias del Semestre</h3>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 16px;">
                    <?php
                    $result->data_seek(0);
                    $materias_mostradas = [];
                    while ($mat = $result->fetch_assoc()):
                        if (in_array($mat['codigo'], $materias_mostradas)) continue;
                        $materias_mostradas[] = $mat['codigo'];
                        $color = $colores[count($materias_mostradas) - 1 % count($colores)];
                    ?>
                    <div style="padding: 16px; border-left: 4px solid <?php echo $color; ?>; background: var(--gris); border-radius: 8px;">
                        <div style="display: flex; justify-content: between; align-items: start; margin-bottom: 8px;">
                            <div style="flex: 1;">
                                <strong style="color: var(--azul-oscuro); font-size: 16px;">
                                    <?php echo htmlspecialchars($mat['codigo']); ?>
                                </strong>
                                <p style="margin: 4px 0; color: var(--gris-oscuro);">
                                    <?php echo htmlspecialchars($mat['nombre']); ?>
                                </p>
                            </div>
                            <span class="badge success"><?php echo $mat['creditos']; ?> créditos</span>
                        </div>
                        <?php if ($mat['profesor']): ?>
                        <div style="font-size: 13px; color: var(--gris-oscuro);">
                            <strong>Profesor:</strong> <?php echo htmlspecialchars($mat['profesor']); ?>
                        </div>
                        <?php endif; ?>
                    </div>
                    <?php endwhile; ?>
                </div>
            </div>

            <?php if (!empty($materias_sin_horario)): ?>
            <div class="alert warning">
                <strong>⚠️ Atención:</strong> Algunas materias aún no tienen horario asignado. 
                Contacta a tu tutor o administrador para más información.
            </div>
            <?php endif; ?>

            <!-- Modal Detalle Clase -->
            <div id="modalClase" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 9999; align-items: center; justify-content: center;">
                <div class="card" style="width: 500px; max-width: 90%; margin: 0; animation: scaleIn 0.3s ease;">
                    <h3 id="tituloClase"></h3>
                    <div style="display: grid; gap: 12px; margin: 20px 0;">
                        <div style="padding: 12px; background: var(--gris); border-radius: 8px;">
                            <strong>Horario:</strong>
                            <p id="horarioClase" style="margin: 4px 0 0 0; color: var(--gris-oscuro);"></p>
                        </div>
                        <div style="padding: 12px; background: var(--gris); border-radius: 8px;">
                            <strong>Salón:</strong>
                            <p id="salonClase" style="margin: 4px 0 0 0; color: var(--gris-oscuro);"></p>
                        </div>
                        <div style="padding: 12px; background: var(--gris); border-radius: 8px;">
                            <strong>Profesor:</strong>
                            <p id="profesorClase" style="margin: 4px 0 0 0; color: var(--gris-oscuro);"></p>
                        </div>
                    </div>
                    <button onclick="cerrarModal()" class="btn secondary" style="width: 100%;">
                        Cerrar
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script src="../../assets/js/main.js"></script>
    <script>
        function verDetalleClase(nombre, codigo, inicio, fin, salon, profesor) {
            document.getElementById('tituloClase').textContent = codigo + ' - ' + nombre;
            document.getElementById('horarioClase').textContent = inicio + ' - ' + fin;
            document.getElementById('salonClase').textContent = salon;
            document.getElementById('profesorClase').textContent = profesor;
            document.getElementById('modalClase').style.display = 'flex';
        }

        function cerrarModal() {
            document.getElementById('modalClase').style.display = 'none';
        }

        document.getElementById('modalClase').addEventListener('click', function(e) {
            if (e.target === this) cerrarModal();
        });
    </script>
</body>
</html>