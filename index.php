<?php
    $archivo = 'js/tareas.json';

    if (file_exists($archivo)) {
        $data = json_decode(file_get_contents($archivo), true);
    }
    
    if (!isset($data['tareas'])) $data['tareas'] = [];
    if (!isset($data['eventos'])) $data['eventos'] = [];
    
    if (!isset($data['ambitos'])) {
        $data['ambitos'] = [
            "UTU" => [
                "color" => "sage",
                "subambitos" => [
                    ["nombre" => "Full Stack", "color" => "blue"],
                    ["nombre" => "Sistemas Operativos", "color" => "gold"],
                    ["nombre" => "Gestión", "color" => "lavender"]
                ]
            ],
            "Día a día" => ["color" => "rose", "subambitos" => []],
            "Trabajo" => ["color" => "terracotta", "subambitos" => []]
        ];
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion'])) {
        $accion = $_POST['accion'];

        if ($accion === 'add_task') {
            $data['tareas'][] = [
                'id' => 't_' . uniqid(),
                'actividad' => $_POST['actividad'],
                'pertenece_a' => $_POST['pertenece_a'],
                'subambito' => $_POST['subambito'] ?? '',
                'estado' => $_POST['estado'],
                'historial' => []
            ];
        } 
        elseif ($accion === 'edit_task') {
            foreach ($data['tareas'] as &$t) {
                if ($t['id'] === $_POST['id']) {
                    $t['actividad'] = $_POST['actividad'];
                    $t['pertenece_a'] = $_POST['pertenece_a'];
                    $t['subambito'] = $_POST['subambito'] ?? '';
                    $t['estado'] = $_POST['estado'];
                }
            }
        } 
        elseif ($accion === 'delete_task') {
            $data['tareas'] = array_values(array_filter($data['tareas'], fn($t) => $t['id'] !== $_POST['id']));
        } 
        elseif ($accion === 'toggle_check') {
            foreach ($data['tareas'] as &$t) {
                if ($t['id'] === $_POST['id']) {
                    $t['estado'] = ($t['estado'] === 'Completado') ? 'Pendiente' : 'Completado';
                }
            }
        }
        elseif ($accion === 'log_work') {
            foreach ($data['tareas'] as &$t) {
                if ($t['id'] === $_POST['id']) {
                    $t['historial'][] = [
                        'fecha' => $_POST['fecha_log'],
                        'comentario' => $_POST['comentario_log']
                    ];
                }
            }
        }

        if ($accion === 'add_event') {
            $data['eventos'][] = [
                'id' => 'e_' . uniqid(),
                'titulo' => $_POST['titulo_evento'],
                'fecha_hora' => $_POST['fecha_hora']
            ];
        } 
        elseif ($accion === 'delete_event') {
            $data['eventos'] = array_values(array_filter($data['eventos'], fn($e) => $e['id'] !== $_POST['id']));
        }

        if ($accion === 'add_ambito') {
            $nuevo_amb = trim($_POST['nombre_ambito']);
            $color_amb = $_POST['color_ambito'] ?? 'sage';
            if (!empty($nuevo_amb) && !isset($data['ambitos'][$nuevo_amb])) {
                $data['ambitos'][$nuevo_amb] = [
                    "color" => $color_amb,
                    "subambitos" => []
                ];
            }
        }
        elseif ($accion === 'delete_ambito') {
            unset($data['ambitos'][$_POST['nombre_ambito']]);
        }
        elseif ($accion === 'add_subambito') {
            $parent = $_POST['parent_ambito'];
            $nuevo_sub = trim($_POST['nombre_subambito']);
            $color_sub = $_POST['color_subambito'] ?? 'sage';
            if (!empty($nuevo_sub) && isset($data['ambitos'][$parent])) {
                $existe = false;
                foreach ($data['ambitos'][$parent]['subambitos'] as $sb) {
                    if ($sb['nombre'] === $nuevo_sub) { $existe = true; break; }
                }
                if (!$existe) {
                    $data['ambitos'][$parent]['subambitos'][] = [
                        "nombre" => $nuevo_sub,
                        "color" => $color_sub
                    ];
                }
            }
        }
        elseif ($accion === 'delete_subambito') {
            $parent = $_POST['parent_ambito'];
            $index = $_POST['subambito_index'];
            if (isset($data['ambitos'][$parent]['subambitos'][$index])) {
                array_splice($data['ambitos'][$parent]['subambitos'], $index, 1);
            }
        }

        file_put_contents($archivo, json_encode($data, JSON_PRETTY_PRINT));

        if (isset($_POST['ajax'])) {
            header('Content-Type: application/json');
            echo json_encode(['status' => 'success', 'data' => $data]);
            exit;
        }

        header("Location: index.php");
        exit;
    }
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lista de Tareas Cozy</title>
    <link rel="stylesheet" href="css/styles.css">
</head>
<body>
    <header class="main-header">
        <div class="header-container">
            <div>
                <h1>Mi Espacio de Tareas</h1>
                <p>Organiza tus días con calma y constancia</p>
            </div>
            <div class="theme-switcher-container">
                <button class="theme-btn" onclick="toggleThemeDropdown()" title="Cambiar Tema Visual">☀︎︎</button>
                <div id="theme-dropdown-menu" class="theme-dropdown">
                    <div class="dropdown-section-title">Modos Claros</div>
                    <button onclick="setTheme('green')">⸙ Verde Sauce</button>
                    <button onclick="setTheme('blue')">༄ Brisa Azul</button>
                    <button onclick="setTheme('gold')">☀ Arena Dorado</button>
                    <button onclick="setTheme('rose')">❀ Rosa Viejo</button>
                    <div class="dropdown-section-title">Modos Oscuros</div>
                    <button onclick="setTheme('dark-green')">✩ Noche Bosque</button>
                    <button onclick="setTheme('dark-blue')">☾ Noche Profunda</button>
                    <button onclick="setTheme('dark-charcoal')">◈ Noche Carbón</button>
                </div>
            </div>
        </div>
    </header>

    <main class="dashboard-grid">
        <section class="panel-tareas">
            <div class="panel-header">
                <h2>Lista de Actividades</h2>
                <div style="display:flex; gap:10px;">
                    <button class="btn btn-secondary" onclick="abrirModalAmbitos()">Gestionar Ámbitos</button>
                    <button class="btn btn-primary" onclick="abrirModalTask('add')">+ Nueva Tarea</button>
                </div>
            </div>

            <table class="tabla">
                <thead>
                    <tr>
                        <th style="width: 5%; text-align: center;">✓</th>
                        <th style="width: 45%;">Actividad</th>
                        <th style="width: 25%;">Ámbito / Subámbito</th>
                        <th style="width: 13%;">Estado</th>
                        <th style="width: 12%;">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($data['tareas'])): ?>
                        <?php foreach ($data['tareas'] as $tarea): 
                            $es_completado = ($tarea['estado'] === 'Completado');
                            $amb_info = $data['ambitos'][$tarea['pertenece_a']] ?? null;
                            $amb_color = $amb_info['color'] ?? 'sage';
                            
                            $sub_color = 'sage';
                            if ($amb_info && isset($amb_info['subambitos'])) {
                                foreach ($amb_info['subambitos'] as $sb) {
                                    if ($sb['nombre'] === $tarea['subambito']) { $sub_color = $sb['color'] ?? 'sage'; break; }
                                }
                            }
                        ?>
                            <tr class="<?php echo $es_completado ? 'fila-completada' : ''; ?>">
                                <td style="text-align: center;">
                                    <form action="index.php" method="POST" style="margin:0;">
                                        <input type="hidden" name="accion" value="toggle_check">
                                        <input type="hidden" name="id" value="<?php echo $tarea['id']; ?>">
                                        <input type="checkbox" class="cozy-checkbox" onChange="this.form.submit()" <?php echo $es_completado ? 'checked' : ''; ?>>
                                    </form>
                                </td>
                                <td><span class="actividad-texto"><?php echo htmlspecialchars($tarea['actividad']); ?></span></td>
                                <td>
                                    <div class="tags-container">
                                        <span class="tag-ambito palette-<?php echo $amb_color; ?>"><?php echo htmlspecialchars($tarea['pertenece_a']); ?></span>
                                        <?php if(!empty($tarea['subambito'])): ?>
                                            <span class="tag-subambito palette-<?php echo $sub_color; ?>"><?php echo htmlspecialchars($tarea['subambito']); ?></span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td>
                                    <?php 
                                    $slug_estado = str_replace(' ', '-', mb_strtolower($tarea['estado'], 'UTF-8'));
                                    echo "<span class='badge estado-{$slug_estado}'>".htmlspecialchars($tarea['estado'])."</span>";
                                    ?>
                                </td>
                                <td>
                                    <div class="action-buttons">
                                        <button class="btn-icon" title="Anotar avance diario" onclick="abrirModalHistorial('<?php echo $tarea['id']; ?>')">📝</button>
                                        <button class="btn-icon" title="Editar" onclick="abrirModalTask('edit', <?php echo htmlspecialchars(json_encode($tarea)); ?>)">✏️</button>
                                        <form action="index.php" method="POST" style="display:inline;" onsubmit="return confirm('¿Eliminar esta tarea?')">
                                            <input type="hidden" name="accion" value="delete_task">
                                            <input type="hidden" name="id" value="<?php echo $tarea['id']; ?>">
                                            <button type="submit" class="btn-icon text-danger">🗑️</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="5" style="text-align:center; padding:40px; color:var(--text-dark); opacity:0.6;">Todo despejado por aquí. ¡Buen trabajo!</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </section>

        <section class="panel-lateral">
            <div class="card">
                <div class="calendar-header-controls">
                    <button class="btn-nav" onclick="cambiarMes(-1)">◀</button>
                    <h3 id="mes-año-titulo">Cargando...</h3>
                    <button class="btn-nav" onclick="cambiarMes(1)">▶</button>
                </div>
                <div id="calendario-contenedor"></div>
            </div>

            <div class="card">
                <h3>Agenda de Eventos</h3>
                <form action="index.php" method="POST" class="inline-form">
                    <input type="hidden" name="accion" value="add_event">
                    <input type="text" name="titulo_evento" placeholder="Nuevo evento..." required>
                    <input type="datetime-local" name="fecha_hora" required>
                    <button type="submit" class="btn btn-secondary">Agregar</button>
                </form>
                <ul class="lista-eventos">
                    <?php if (!empty($data['eventos'])): ?>
                        <?php foreach ($data['eventos'] as $evento): $time = strtotime($evento['fecha_hora']); ?>
                            <li>
                                <div><strong><?php echo date('d/m H:i', $time); ?></strong> - <span><?php echo htmlspecialchars($evento['titulo']); ?></span></div>
                                <form action="index.php" method="POST" style="margin:0;">
                                    <input type="hidden" name="accion" value="delete_event">
                                    <input type="hidden" name="id" value="<?php echo $evento['id']; ?>">
                                    <button type="submit" class="btn-icon">✕</button>
                                </form>
                            </li>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </ul>
            </div>
        </section>
    </main>

    <!-- MODAL DETALLES DEL DIA -->
    <div id="modal-detalle-dia" class="modal">
        <div class="modal-content">
            <span class="close-modal" onclick="cerrarModal('modal-detalle-dia')">&times;</span>
            <h3 id="detalle-dia-titulo">Actividad del Día</h3>
            <div id="detalle-dia-contenido"></div>
        </div>
    </div>

    <!-- MODAL GESTIÓN ÁMBITOS -->
    <div id="modal-ambitos" class="modal">
        <div class="modal-content" style="max-width: 620px;">
            <span class="close-modal" onclick="cerrarModalAmbitos()">&times;</span>
            <h3>Gestión de Ámbitos y Categorías</h3>
            <form onsubmit="ejecutarAccionAmbito(event, this)" class="inline-form" style="margin-bottom: 25px; gap:8px;">
                <input type="hidden" name="accion" value="add_ambito">
                <input type="text" name="nombre_ambito" placeholder="Nuevo ámbito principal..." required style="flex:2;">
                <select name="color_ambito" style="flex:1;" id="combo-colores-base"></select>
                <button type="submit" class="btn btn-primary">Crear</button>
            </form>
            <div class="ambitos-lista-gestion"></div>
        </div>
    </div>

    <!-- MODAL FORMULARIO TAREA -->
    <div id="modal-tarea" class="modal">
        <div class="modal-content">
            <span class="close-modal" onclick="cerrarModal('modal-tarea')">&times;</span>
            <h3 id="modal-titulo">Nueva Tarea</h3>
            <form action="index.php" method="POST">
                <input type="hidden" name="accion" id="task-action" value="add_task">
                <input type="hidden" name="id" id="task-id" value="">
                <label>Descripción de la Actividad</label>
                <input type="text" name="actividad" id="task-actividad" required>
                <label>Ámbito Principal</label>
                <select name="pertenece_a" id="task-ambito" required onchange="actualizarDropdownSubambitos()"></select>
                <label>Subámbito específico</label>
                <select name="subambito" id="task-subambito"></select>
                <label>Estado Actual</label>
                <select name="estado" id="task-estado" required>
                    <option value="Pendiente">Pendiente</option>
                    <option value="Empezado">Empezado</option>
                    <option value="En progreso">En progreso</option>
                    <option value="Completado">Completado</option>
                </select>
                <div style="text-align:right; margin-top:20px;">
                    <button type="button" class="btn" onclick="cerrarModal('modal-tarea')">Cancelar</button>
                    <button type="submit" class="btn btn-primary">Guardar Cambios</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL HISTORIAL -->
    <div id="modal-historial" class="modal">
        <div class="modal-content">
            <span class="close-modal" onclick="cerrarModal('modal-historial')">&times;</span>
            <h3>Registrar Progreso Diario</h3>
            <form action="index.php" method="POST">
                <input type="hidden" name="accion" value="log_work">
                <input type="hidden" name="id" id="history-task-id" value="">
                <label>Fecha</label>
                <input type="date" name="fecha_log" value="<?php echo date('Y-m-d'); ?>" required>
                <label>Avance</label>
                <textarea name="comentario_log" rows="3" required></textarea>
                <div style="text-align:right; margin-top:20px;">
                    <button type="button" class="btn" onclick="cerrarModal('modal-historial')">Cancelar</button>
                    <button type="submit" class="btn btn-primary">Registrar</button>
                </div>
            </form>
        </div>
    </div>

    <script>const appData = <?php echo json_encode($data); ?>;</script>
    <script src="js/scripts.js"></script>
</body>
</html>