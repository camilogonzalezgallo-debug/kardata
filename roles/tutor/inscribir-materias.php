<?php
session_start();
if (!isset($_SESSION['id']) || $_SESSION['rol'] != 'tutor') {
    header("Location: ../../index.php");
    exit();
}
include "../../config/conexion.php";

$id_tutor = $_SESSION['id'];
$mensaje = '';
$tipo_mensaje = '';

// Inscribir materia directamente
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['inscribir_directo'])) {
    $id_estudiante = $_POST['id_estudiante'];
    $id_materia = $_POST['id_materia'];
    
    // Verificar que el estudiante pertenece al tutor
    $sql_check = "SELECT * FROM tutor_estudiante WHERE id_tutor = ? AND id_estudiante = ? AND activa = 1";
    $stmt = $conn->prepare($sql_check);
    $stmt->bind_param("ii", $id_tutor, $id_estudiante);
    $stmt->execute();
    
    if ($stmt->get_result()->num_rows > 0) {
        // Verificar que no esté ya inscrito
        $sql_check2 = "SELECT * FROM cargas_academicas WHERE id_estudiante = ? AND id_materia = ?";
        $stmt2 = $conn->prepare($sql_check2);
        $stmt2->bind_param("ii", $id_estudiante, $id_materia);
        $stmt2->execute();
        
        if ($stmt2->get_result()->num_rows == 0) {
            // Inscribir materia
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
        } else {
            $mensaje = "El estudiante ya está inscrito en esta materia";
            $tipo_mensaje = "warning";
        }
    } else {
        $mensaje = "No tienes permiso para inscribir a este estudiante";
        $tipo_mensaje = "danger";
    }
}

// Dar de baja una materia
if (isset($_GET['baja'])) {
    $id_carga = $_GET['baja'];
    $id_estudiante = $_GET['estudiante'];
    
    // Verificar permiso
    $sql_check = "SELECT * FROM tutor_estudiante WHERE id_tutor = ? AND id_estudiante = ? AND activa = 1";
    $stmt = $conn->prepare($sql_check);
    $stmt->bind_param("ii", $id_tutor, $id_estudiante);
    $stmt->execute();
    
    if ($stmt->get_result()->num_rows > 0) {
        $sql = "DELETE FROM cargas_academicas WHERE id = ? AND id_estudiante = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ii", $id_carga, $id_estudiante);
        
        if ($stmt->execute()) {
            $mensaje = "Materia dada de baja exitosamente";
            $tipo_mensaje = "success";
        } else {
            $mensaje = "Error al dar de baja la materia";
            $tipo_mensaje = "danger";
        }
    }
}

// Obtener mis estudiantes con promedio en escala 0–10
$sql_estudiantes = "SELECT u.*, 
                    COUNT(DISTINCT ca.id) as total_materias,
                    SUM(CASE WHEN ca.estado = 'Aprobado' THEN m.creditos ELSE 0 END) as creditos,
                    AVG(CASE WHEN ca.estado = 'Aprobado' AND ca.calificacion IS NOT NULL THEN ca.calificacion/10 END) as promedio
                    FROM usuarios u
                    JOIN tutor_estudiante te ON u.id = te.id_estudiante
                    LEFT JOIN cargas_academicas ca ON u.id = ca.id_estudiante
                    LEFT JOIN materias m ON ca.id_materia = m.id
                    WHERE te.id_tutor = ? AND te.activa = 1
                    GROUP BY u.id
                    ORDER BY u.nombre";
$stmt = $conn->prepare($sql_estudiantes);
$stmt->bind_param("i", $id_tutor);
$stmt->execute();
$mis_estudiantes = $stmt->get_result();

// Obtener todas las materias disponibles
$materias_disponibles = $conn->query("SELECT * FROM materias WHERE activa = 1 ORDER BY nombre");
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
            <a href="inscribir-materias.php" class="active">➕ Inscribir Materias</a>
            <a href="propuestas.php">📋 Propuestas</a>
            <a href="mis-estudiantes.php">👨‍🎓 Mis Estudiantes</a>
        </div>

        <div class="main">
            <?php if ($mensaje): ?>
            <div class="alert <?php echo $tipo_mensaje; ?>">
                <?php echo $tipo_mensaje === 'success' ? '✓' : ($tipo_mensaje === 'warning' ? '⚠' : '✕'); ?> 
                <?php echo $mensaje; ?>
            </div>
            <?php endif; ?>

            <div class="card">
                <h3>Inscribir Estudiante en Materia</h3>
                <form method="POST">
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
                        <div>
                            <label>Seleccionar Estudiante</label>
                            <select name="id_estudiante" id="selectEstudiante" required onchange="cargarMaterias(this.value)">
                                <option value="">-- Seleccione un estudiante --</option>
                                <?php 
                                $mis_estudiantes->data_seek(0);
                                while ($est = $mis_estudiantes->fetch_assoc()): 
                                ?>
                                    <option value="<?php echo $est['id']; ?>">
                                        <?php echo htmlspecialchars($est['nombre']); ?> 
                                        (<?php echo $est['total_materias']; ?> materias)
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div>
                            <label>Seleccionar Materia</label>
                            <select name="id_materia" id="selectMateria" required>
                                <option value="">-- Seleccione una materia --</option>
                                <?php while ($mat = $materias_disponibles->fetch_assoc()): ?>
                                    <option value="<?php echo $mat['id']; ?>">
                                        <?php echo htmlspecialchars($mat['codigo']); ?> - 
                                        <?php echo htmlspecialchars($mat['nombre']); ?> 
                                        (<?php echo $mat['creditos']; ?> créditos)
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                    </div>
                    <button type="submit" name="inscribir_directo" class="btn">
                        ➕ Inscribir Materia
                    </button>
                </form>
            </div>

            <div id="cargaActual" style="display: none;">
                <div class="card">
                    <h3>Carga Académica Actual del Estudiante</h3>
                    <div id="listaMaterias">
                        <div class="loading" style="margin: 40px auto;"></div>
                    </div>
                </div>
            </div>

            <div class="card">
                <h3>Gestión Rápida por Estudiante</h3>
                <?php 
                $mis_estudiantes->data_seek(0);
                if ($mis_estudiantes->num_rows > 0): 
                ?>
                <div style="display: grid; gap: 16px;">
                    <?php while ($est = $mis_estudiantes->fetch_assoc()): ?>
                    <div style="padding: 20px; background: var(--gris); border-radius: 12px; border-left: 4px solid var(--turquesa);">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px;">
                            <div>
                                <strong style="font-size: 18px; color: var(--azul-oscuro);">
                                    <?php echo htmlspecialchars($est['nombre']); ?>
                                </strong>
                                <p style="margin: 4px 0 0 0; color: var(--gris-oscuro);">
                                    <?php echo htmlspecialchars($est['correo']); ?>
                                </p>
                            </div>
                            <div style="text-align: right;">
                                <span class="badge success">
                                    <?php echo $est['total_materias']; ?> materias
                                </span>
                                <span class="badge" style="background: var(--azul); margin-left: 8px;">
                                    <?php echo $est['creditos']; ?> créditos
                                </span>
                            </div>
                        </div>
                        <button onclick="verCargaCompleta(<?php echo $est['id']; ?>)" class="btn" style="width: 100%;">
                            👁️ Ver y Gestionar Carga Académica
                        </button>
                    </div>
                    <?php endwhile; ?>
                </div>
                <?php else: ?>
                <div style="text-align: center; padding: 60px;">
                    <div style="font-size: 64px; margin-bottom: 16px;">👨‍🎓</div>
                    <p style="color: var(--gris-oscuro); font-size: 18px;">
                        No tienes estudiantes asignados
                    </p>
                </div>
                <?php endif; ?>
            </div>

            <!-- Modal Ver Carga Completa -->
            <div id="modalCarga" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 9999; align-items: center; justify-content: center; overflow-y: auto; padding: 20px;">
                <div class="card" style="width: 800px; max-width: 100%; margin: 40px auto; animation: scaleIn 0.3s ease;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                        <h3 style="margin: 0;">Carga Académica Completa</h3>
                        <button onclick="cerrarModalCarga()" class="btn danger" style="padding: 8px 16px;">✕ Cerrar</button>
                    </div>
                    <div id="contenidoCarga">
                        <div class="loading" style="margin: 40px auto;"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="../../assets/js/main.js"></script>
    <script>
        function cargarMaterias(idEstudiante) {
            if (!idEstudiante) {
                document.getElementById('cargaActual').style.display = 'none';
                return;
            }

            document.getElementById('cargaActual').style.display = 'block';
            document.getElementById('listaMaterias').innerHTML = '<div class="loading" style="margin: 40px auto;"></div>';

            fetch(`get-carga-estudiante.php?id=${idEstudiante}`)
                .then(response => response.text())
                .then(html => {
                    document.getElementById('listaMaterias').innerHTML = html;
                })
                .catch(error => {
                    document.getElementById('listaMaterias').innerHTML = 
                        '<p style="text-align: center; color: var(--danger);">Error al cargar materias</p>';
                });
        }

        function verCargaCompleta(idEstudiante) {
            document.getElementById('modalCarga').style.display = 'flex';
            document.getElementById('contenidoCarga').innerHTML = '<div class="loading" style="margin: 40px auto;"></div>';

            fetch(`get-carga-completa.php?id=${idEstudiante}`)
                .then(response => response.text())
                .then(html => {
                    document.getElementById('contenidoCarga').innerHTML = html;
                })
                .catch(error => {
                    document.getElementById('contenidoCarga').innerHTML = 
                        '<p style="text-align: center; color: var(--danger);">Error al cargar información</p>';
                });
        }

        function cerrarModalCarga() {
            document.getElementById('modalCarga').style.display = 'none';
        }

        document.getElementById('modalCarga').addEventListener('click', function(e) {
            if (e.target === this) cerrarModalCarga();
        });

        function confirmarBaja(id, nombre) {
            if (confirm(`¿Estás seguro de dar de baja la materia "${nombre}"?`)) {
                window.location.href = `inscribir-materias.php?baja=${id}&estudiante=${document.getElementById('selectEstudiante').value}`;
            }
        }
    </script>
</body>
</html>