<?php
session_start();
if (!isset($_SESSION['id']) || $_SESSION['rol'] != 'admin') {
    header("Location: ../../index.php");
    exit();
}
include "../../config/conexion.php";

$mensaje = '';
$tipo_mensaje = '';

// Inscribir materia a estudiante
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['inscribir'])) {
    $id_estudiante = $_POST['id_estudiante'];
    $id_materia = $_POST['id_materia'];
    
    // Verificar si ya está inscrito
    $check = $conn->prepare("SELECT id FROM cargas_academicas WHERE id_estudiante = ? AND id_materia = ?");
    $check->bind_param("ii", $id_estudiante, $id_materia);
    $check->execute();
    
    if ($check->get_result()->num_rows > 0) {
        $mensaje = "El estudiante ya está inscrito en esta materia";
        $tipo_mensaje = "warning";
    } else {
        $sql = "INSERT INTO cargas_academicas (id_estudiante, id_materia, estado) VALUES (?, ?, 'Cursando')";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ii", $id_estudiante, $id_materia);
        
        if ($stmt->execute()) {
            $mensaje = "Materia inscrita exitosamente";
            $tipo_mensaje = "success";
        } else {
            $mensaje = "Error al inscribir materia";
            $tipo_mensaje = "danger";
        }
    }
}

// Eliminar inscripción
if (isset($_GET['eliminar'])) {
    $id_carga = $_GET['eliminar'];
    $sql = "DELETE FROM cargas_academicas WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id_carga);
    
    if ($stmt->execute()) {
        $mensaje = "Inscripción eliminada";
        $tipo_mensaje = "success";
    }
}

// Actualizar calificación
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['actualizar_calificacion'])) {
    $id_carga = $_POST['id_carga'];
    $calificacion = $_POST['calificacion'];
    
    $sql = "UPDATE cargas_academicas SET calificacion = ? WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("di", $calificacion, $id_carga);
    
    if ($stmt->execute()) {
        $mensaje = "Calificación actualizada";
        $tipo_mensaje = "success";
    }
}

// Obtener estudiantes
$estudiantes = $conn->query("SELECT id, nombre, correo FROM usuarios WHERE rol = 'estudiante' ORDER BY nombre");

// Obtener materias
$materias = $conn->query("SELECT id, nombre, codigo, creditos FROM materias WHERE activa = 1 ORDER BY nombre");

// Obtener todas las inscripciones
$sql_inscripciones = "SELECT ca.*, 
                      e.nombre as estudiante_nombre,
                      m.nombre as materia_nombre,
                      m.codigo,
                      m.creditos
                      FROM cargas_academicas ca
                      JOIN usuarios e ON ca.id_estudiante = e.id
                      JOIN materias m ON ca.id_materia = m.id
                      ORDER BY e.nombre, m.nombre";
$inscripciones = $conn->query($sql_inscripciones);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inscribir Materias | Kardata</title>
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
            <a href="dashboard.php">📊 Inicio</a>
            <a href="estudiantes.php">👨‍🎓 Estudiantes</a>
            <a href="tutores.php">👨‍🏫 Tutores</a>
            <a href="materias.php">📚 Materias</a>
            <a href="inscribir_materias.php" class="active">➕ Inscribir Materias</a>
            <a href="cargas.php">📋 Validar Cargas</a>
        </div>

        <div class="main">
            <?php if ($mensaje): ?>
            <div class="alert <?php echo $tipo_mensaje; ?>">
                <?php echo $tipo_mensaje === 'success' ? '✓' : ($tipo_mensaje === 'warning' ? '⚠' : '✕'); ?> 
                <?php echo $mensaje; ?>
            </div>
            <?php endif; ?>

            <div class="card">
                <h3>Inscribir Estudiante a Materia</h3>
                <form method="POST">
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
                        <div>
                            <label>Seleccionar Estudiante</label>
                            <select name="id_estudiante" required>
                                <option value="">-- Seleccione un estudiante --</option>
                                <?php while ($est = $estudiantes->fetch_assoc()): ?>
                                    <option value="<?php echo $est['id']; ?>">
                                        <?php echo htmlspecialchars($est['nombre']); ?> - 
                                        <?php echo htmlspecialchars($est['correo']); ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div>
                            <label>Seleccionar Materia</label>
                            <select name="id_materia" required>
                                <option value="">-- Seleccione una materia --</option>
                                <?php while ($mat = $materias->fetch_assoc()): ?>
                                    <option value="<?php echo $mat['id']; ?>">
                                        <?php echo htmlspecialchars($mat['codigo']); ?> - 
                                        <?php echo htmlspecialchars($mat['nombre']); ?> 
                                        (<?php echo $mat['creditos']; ?> créditos)
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                    </div>
                    <button type="submit" name="inscribir" class="btn">Inscribir Materia</button>
                </form>
            </div>

            <div class="card">
                <h3>Todas las Inscripciones</h3>
                <input type="text" id="searchInscripciones" placeholder="🔍 Buscar inscripción..." 
                       style="max-width: 400px; margin-bottom: 20px;" 
                       onkeyup="filterTable('searchInscripciones', 'tableInscripciones')">
                
                <?php if ($inscripciones->num_rows > 0): ?>
                <div style="max-height: 600px; overflow-y: auto;">
                    <table class="table" id="tableInscripciones">
                        <thead>
                            <tr>
                                <th>Estudiante</th>
                                <th>Materia</th>
                                <th>Créditos</th>
                                <th>Estado</th>
                                <th>Calificación</th>
                                <th>Fecha</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($insc = $inscripciones->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($insc['estudiante_nombre']); ?></td>
                                <td>
                                    <strong><?php echo htmlspecialchars($insc['codigo']); ?></strong> - 
                                    <?php echo htmlspecialchars($insc['materia_nombre']); ?>
                                </td>
                                <td><?php echo $insc['creditos']; ?></td>
                                <td>
                                    <?php
                                    $badge = 'warning';
                                    if ($insc['estado'] == 'Aprobado') $badge = 'success';
                                    elseif ($insc['estado'] == 'Rechazado') $badge = 'danger';
                                    ?>
                                    <span class="badge <?php echo $badge; ?>">
                                        <?php echo htmlspecialchars($insc['estado']); ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($insc['calificacion']): ?>
                                        <strong style="color: <?php echo $insc['calificacion'] >= 70 ? 'var(--success)' : 'var(--danger)'; ?>">
                                            <?php echo number_format($insc['calificacion'], 1); ?>
                                        </strong>
                                    <?php else: ?>
                                        <button onclick="abrirModalCalificacion(<?php echo $insc['id']; ?>, '<?php echo htmlspecialchars($insc['estudiante_nombre']); ?>', '<?php echo htmlspecialchars($insc['codigo']); ?>')" 
                                                class="btn secondary" style="padding: 4px 10px; font-size: 12px;">
                                            Asignar
                                        </button>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo date('d/m/Y', strtotime($insc['fecha_inscripcion'])); ?></td>
                                <td>
                                    <button onclick="if(confirm('¿Eliminar inscripción?')) window.location.href='?eliminar=<?php echo $insc['id']; ?>'" 
                                            class="btn danger" style="padding: 6px 12px;">
                                        🗑️ Eliminar
                                    </button>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <div style="text-align: center; padding: 60px;">
                    <div style="font-size: 64px; margin-bottom: 16px;">📚</div>
                    <p style="color: var(--gris-oscuro); font-size: 18px;">No hay inscripciones registradas</p>
                </div>
                <?php endif; ?>
            </div>

            <!-- Modal Calificación -->
            <div id="modalCalificacion" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 9999; align-items: center; justify-content: center;">
                <div class="card" style="width: 500px; max-width: 90%; margin: 0; animation: scaleIn 0.3s ease;">
                    <h3>Asignar Calificación</h3>
                    <p id="infoEstudiante" style="color: var(--gris-oscuro); margin-bottom: 20px;"></p>
                    <form method="POST">
                        <input type="hidden" name="id_carga" id="idCarga">
                        <label>Calificación (0-100)</label>
                        <input type="number" name="calificacion" min="0" max="100" step="0.1" required>
                        <div style="display: flex; gap: 12px; margin-top: 16px;">
                            <button type="submit" name="actualizar_calificacion" class="btn">Guardar Calificación</button>
                            <button type="button" onclick="cerrarModalCalificacion()" class="btn secondary">Cancelar</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script src="../../assets/js/main.js"></script>
    <script>
        function abrirModalCalificacion(id, estudiante, materia) {
            document.getElementById('idCarga').value = id;
            document.getElementById('infoEstudiante').textContent = `Estudiante: ${estudiante} | Materia: ${materia}`;
            document.getElementById('modalCalificacion').style.display = 'flex';
        }

        function cerrarModalCalificacion() {
            document.getElementById('modalCalificacion').style.display = 'none';
        }

        document.getElementById('modalCalificacion').addEventListener('click', function(e) {
            if (e.target === this) cerrarModalCalificacion();
        });
    </script>
</body>
</html>