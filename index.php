<?php
    // Definimos la ruta del archivo JSON que funciona como nuestra base de datos local.
    $archivo = 'js/tareas.json';

    // Comprobamos si el archivo JSON existe en el servidor.
    if (file_exists($archivo)) {
        // Leemos el contenido del archivo y lo convertimos a un array asociativo de PHP usando 'true'.
        $data = json_decode(file_get_contents($archivo), true);
    }
    
    // Si la lectura falló o las claves principales no existen en el JSON, las inicializamos como arrays vacíos.
    if (!isset($data['tareas'])) $data['tareas'] = [];
    if (!isset($data['eventos'])) $data['eventos'] = [];
    
    // Si no existen los ámbitos (categorías), creamos una estructura predeterminada con colores y subámbitos.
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

    // Evaluamos si el servidor recibió una petición por método POST y si se definió una acción a ejecutar.
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion'])) {
        $accion = $_POST['accion'];

        // --- ACCIÓN: AGREGAR TAREA ---
        if ($accion === 'add_task') {
            // Insertamos un nuevo elemento al final del array de tareas con un ID único autogenerado.
            $data['tareas'][] = [
                'id' => 't_' . uniqid(), // Prefijo 't_' seguido de un identificador basado en microsegundos.
                'actividad' => $_POST['actividad'],
                'pertenece_a' => $_POST['pertenece_a'], // Ámbito principal
                'subambito' => $_POST['subambito'] ?? '', // Operador de fusión nula por si no se seleccionó subámbito.
                'estado' => $_POST['estado'],
                'historial' => [] // Array preparado para recibir registros de bitácora o avances.
            ];

        // --- ACCIÓN: EDITAR TAREA ---
        } elseif ($accion === 'edit_task') {
            // Recorremos las tareas por referencia ('&') para poder modificar directamente los datos del array original.
            foreach ($data['tareas'] as &$t) {
                if ($t['id'] === $_POST['id']) {
                    $t['actividad'] = $_POST['actividad'];
                    $t['pertenece_a'] = $_POST['pertenece_a'];
                    $t['subambito'] = $_POST['subambito'] ?? '';
                    $t['estado'] = $_POST['estado'];
                }
            }

        // --- ACCIÓN: ELIMINAR TAREA ---
        } elseif ($accion === 'delete_task') {
            // Filtramos el array descartando la tarea cuyo ID coincida con el recibido por POST.
            // array_values reindexa las claves numéricas consecutivamente tras el filtrado.
            $data['tareas'] = array_values(array_filter($data['tareas'], fn($t) => $t['id'] !== $_POST['id']));

        // --- ACCIÓN: CAMBIAR ESTADO RÁPIDO (CHECKBOX) ---
        } elseif ($accion === 'toggle_check') {
            // Alterna de manera directa el estado de la tarea entre 'Completado' y 'Pendiente'.
            foreach ($data['tareas'] as &$t) {
                if ($t['id'] === $_POST['id']) {
                    $t['estado'] = ($t['estado'] === 'Completado') ? 'Pendiente' : 'Completado';
                }
            }

        // --- ACCIÓN: REGISTRAR AVANCE DIARIO ---
        } elseif ($accion === 'log_work') {
            // Busca la tarea correspondiente e inyecta un nuevo nodo de historial con fecha y comentario.
            foreach ($data['tareas'] as &$t) {
                if ($t['id'] === $_POST['id']) {
                    $t['historial'][] = [
                        'fecha' => $_POST['fecha_log'],
                        'comentario' => $_POST['comentario_log']
                    ];
                }
            }
        }

        // --- ACCIÓN: AGREGAR EVENTO AL CALENDARIO ---
        if ($accion === 'add_event') {
            $data['eventos'][] = [
                'id' => 'e_' . uniqid(), // ID único para el evento.
                'titulo' => $_POST['titulo_evento'],
                'fecha_hora' => $_POST['fecha_hora']
            ];

        // --- ACCIÓN: ELIMINAR EVENTO ---
        } elseif ($accion === 'delete_event') {
            // Filtra y remueve el evento deseado, reindexando las llaves del array.
            $data['eventos'] = array_values(array_filter($data['eventos'], fn($e) => $e['id'] !== $_POST['id']));
        }

        // --- ACCIÓN: CREAR ÁMBITO PRINCIPAL ---
        if ($accion === 'add_ambito') {
            $nuevo_amb = trim($_POST['nombre_ambito']);
            $color_amb = $_POST['color_ambito'] ?? 'sage';
            // Validamos que no esté vacío y que no exista previamente para evitar duplicados.
            if (!empty($nuevo_amb) && !isset($data['ambitos'][$nuevo_amb])) {
                $data['ambitos'][$nuevo_amb] = [
                    "color" => $color_amb,
                    "subambitos" => []
                ];
            }

        // --- ACCIÓN: ELIMINAR ÁMBITO PRINCIPAL ---
        } elseif ($accion === 'delete_ambito') {
            // Elimina la clave entera del array asociativo de ámbitos.
            unset($data['ambitos'][$_POST['nombre_ambito']]);

        // --- ACCIÓN: AGREGAR SUBÁMBITO ---
        } elseif ($accion === 'add_subambito') {
            $parent = $_POST['parent_ambito']; // Ámbito padre al que pertenecerá.
            $nuevo_sub = trim($_POST['nombre_subambito']);
            $color_sub = $_POST['color_subambito'] ?? 'sage';
            
            if (!empty($nuevo_sub) && isset($data['ambitos'][$parent])) {
                $existe = false;
                // Verificamos de forma manual que el subámbito no exista bajo este mismo padre.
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

        // --- ACCIÓN: ELIMINAR SUBÁMBITO ---
        } elseif ($accion === 'delete_subambito') {
            $parent = $_POST['parent_ambito'];
            $index = $_POST['subambito_index']; // Índice numérico del subámbito dentro de la lista.
            if (isset($data['ambitos'][$parent]['subambitos'][$index])) {
                // Elimina el elemento en la posición dada y compacta el espacio vacío.
                array_splice($data['ambitos'][$parent]['subambitos'], $index, 1);
            }
        }

        // Guardamos los datos actualizados de vuelta en el archivo JSON formateado de forma legible (PRETTY_PRINT).
        file_put_contents($archivo, json_encode($data, JSON_PRETTY_PRINT));

        // Si la petición fue hecha mediante JavaScript (Fetch/AJAX), respondemos puramente en JSON y detenemos el script.
        if (isset($_POST['ajax'])) {
            header('Content-Type: application/json');
            echo json_encode(['status' => 'success', 'data' => $data]);
            exit;
        }

        // En caso de ser un envío de formulario clásico, recargamos la página limpia para evitar reenvíos al refrescar.
        header("Location: index.php");
        exit;
    }
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lista de Tareas</title>
    <!-- Vinculación de los estilos en cascada CSS externos -->
    <link rel="stylesheet" href="css/styles.css">
</head>
<body>
    <!-- Encabezado Principal de la Aplicación -->
    <header class="main-header">
        <div class="header-container">
            <div>
                <h1>Mi Espacio</h1>
                <p>Organiza tus días con calma y constancia</p>
            </div>
            <!-- Contenedor del Selector Dinámico de Temas Visuales -->
            <div class="theme-switcher-container">
                <!-- Botón de disparo que despliega u oculta el menú flotante -->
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

    <!-- Layout principal organizado mediante CSS Grid -->
    <main class="dashboard-grid">
        <!-- Bloque Izquierdo / Central: Vista Principal de Tareas -->
        <section class="panel-tareas">
            <div class="panel-header">
                <h2>Lista de Actividades</h2>
                <div style="display:flex; gap:10px;">
                    <!-- Botonera para detonar ventanas modales mediante JS -->
                    <button class="btn btn-secondary" onclick="abrirModalAmbitos()">Gestionar Ámbitos</button>
                    <button class="btn btn-primary" onclick="abrirModalTask('add')">+ Nueva Tarea</button>
                </div>
            </div>

            <!-- Tabla de datos estructurada para las tareas -->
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
                    <?php if (!empty($data['tareas'])) { ?>
                        <?php foreach ($data['tareas'] as $tarea) { 
                            // Evaluamos propiedades individuales para setear estilos específicos dinámicamente.
                            $es_completado = ($tarea['estado'] === 'Completado');
                            $amb_info = $data['ambitos'][$tarea['pertenece_a']] ?? null;
                            $amb_color = $amb_info['color'] ?? 'sage';
                            
                            // Determinamos el color asignado al subámbito si existe.
                            $sub_color = 'sage';
                            if ($amb_info && isset($amb_info['subambitos'])) {
                                foreach ($amb_info['subambitos'] as $sb) {
                                    if ($sb['nombre'] === $tarea['subambito']) { 
                                        $sub_color = $sb['color'] ?? 'sage'; 
                                        break; 
                                    }
                                }
                            }
                        ?>
                            <!-- Si la tarea está completada, se le asigna una clase CSS opaca/tachada -->
                            <tr class="<?php echo $es_completado ? 'fila-completada' : ''; ?>">
                                <td style="text-align: center;">
                                    <!-- Formulario invisible individual. Al cambiar el checkbox (onChange), se dispara el submit del form por JS -->
                                    <form action="index.php" method="POST" style="margin:0;">
                                        <input type="hidden" name="accion" value="toggle_check">
                                        <input type="hidden" name="id" value="<?php echo $tarea['id']; ?>">
                                        <input type="checkbox" class="cozy-checkbox" onChange="this.form.submit()" <?php echo $es_completado ? 'checked' : ''; ?>>
                                    </form>
                                </td>
                                <!-- Evitamos inyecciones XSS aplicando htmlspecialchars a las cadenas ingresadas por el usuario -->
                                <td><span class="actividad-texto"><?php echo htmlspecialchars($tarea['actividad']); ?></span></td>
                                <td>
                                    <!-- Contenedor de Etiquetas (Badges) coloreadas segun configuración -->
                                    <div class="tags-container">
                                        <span class="tag-ambito palette-<?php echo $amb_color; ?>"><?php echo htmlspecialchars($tarea['pertenece_a']); ?></span>
                                        <?php if(!empty($tarea['subambito'])) { ?>
                                            <span class="tag-subambito palette-<?php echo $sub_color; ?>"><?php echo htmlspecialchars($tarea['subambito']); ?></span>
                                        <?php } ?>
                                    </div>
                                </td>
                                <td>
                                    <?php 
                                    // Transformamos el estado a minúsculas y reemplazamos espacios por guiones para generar una clase limpia (ej: 'en-progreso')
                                    $slug_estado = str_replace(' ', '-', mb_strtolower($tarea['estado'], 'UTF-8'));
                                    echo "<span class='badge estado-{$slug_estado}'>".htmlspecialchars($tarea['estado'])."</span>";
                                    ?>
                                </td>
                                <td>
                                    <!-- Grupo de acciones por registro -->
                                    <div class="action-buttons">
                                        <!-- Botones que capturan datos e invocan funciones de JS para hidratar y abrir modales -->
                                        <button class="btn-icon" title="Anotar avance diario" onclick="abrirModalHistorial('<?php echo $tarea['id']; ?>')">📝</button>
                                        <button class="btn-icon" title="Editar" onclick="abrirModalTask('edit', <?php echo htmlspecialchars(json_encode($tarea)); ?>)">✏️</button>
                                        
                                        <!-- Formulario de eliminación con confirmación preventiva en línea -->
                                        <form action="index.php" method="POST" style="display:inline;" onsubmit="return confirm('¿Eliminar esta tarea?')">
                                            <input type="hidden" name="accion" value="delete_task">
                                            <input type="hidden" name="id" value="<?php echo $tarea['id']; ?>">
                                            <button type="submit" class="btn-icon text-danger">🗑️</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php } ?>
                    <?php } else { ?>
                        <!-- Mensaje alternativo si la lista de tareas se encuentra vacía -->
                        <tr><td colspan="5" style="text-align:center; padding:40px; color:var(--text-dark); opacity:0.6;">Todo despejado por aquí. ¡Buen trabajo!</td></tr>
                    <?php } ?>
                </tbody>
            </table>
        </section>

        <!-- Bloque Derecho: Panel Lateral (Calendario y Agenda) -->
        <section class="panel-lateral">
            <!-- Bloque del Calendario Visual -->
            <div class="card">
                <div class="calendar-header-controls">
                    <button class="btn-nav" onclick="cambiarMes(-1)">◀</button>
                    <h3 id="mes-año-titulo">Cargando...</h3>
                    <button class="btn-nav" onclick="cambiarMes(1)">▶</button>
                </div>
                <!-- El contenedor de abajo se poblará dinámicamente mediante el archivo js/scripts.js -->
                <div id="calendario-contenedor"></div>
            </div>

            <!-- Bloque de Agenda y Eventos -->
            <div class="card">
                <h3>Agenda de Eventos</h3>
                <!-- Formulario inline para adición expedita de eventos cronometrados -->
                <form action="index.php" method="POST" class="inline-form">
                    <input type="hidden" name="accion" value="add_event">
                    <input type="text" name="titulo_evento" placeholder="Nuevo evento..." required>
                    <input type="datetime-local" name="fecha_hora" required>
                    <button type="submit" class="btn btn-secondary">Agregar</button>
                </form>
                <!-- Renderizado iterativo de la lista de eventos guardados -->
                <ul class="lista-eventos">
                    <?php if (!empty($data['eventos'])) { ?>
                        <?php foreach ($data['eventos'] as $evento) { $time = strtotime($evento['fecha_hora']); ?>
                            <li>
                                <div><strong><?php echo date('d/m H:i', $time); ?></strong> - <span><?php echo htmlspecialchars($evento['titulo']); ?></span></div>
                                <!-- Botón de descarte inmediato del evento -->
                                <form action="index.php" method="POST" style="margin:0;">
                                    <input type="hidden" name="accion" value="delete_event">
                                    <input type="hidden" name="id" value="<?php echo $evento['id']; ?>">
                                    <button type="submit" class="btn-icon">✕</button>
                                </form>
                            </li>
                        <?php } ?>
                    <?php } ?>
                </ul>
            </div>
        </section>
    </main>

    <!-- ========================================== -->
    <!--  SECCIÓN DE VENTANAS MODALES INTERACTIVAS   -->
    <!-- ========================================== -->

    <!-- MODAL 1: DETALLES ESPECÍFICOS DE UN DÍA DEL CALENDARIO -->
    <div id="modal-detalle-dia" class="modal">
        <div class="modal-content">
            <span class="close-modal" onclick="cerrarModal('modal-detalle-dia')">&times;</span>
            <h3 id="detalle-dia-titulo">Actividad del Día</h3>
            <div id="detalle-dia-contenido"></div>
        </div>
    </div>

    <!-- MODAL 2: GESTIÓN DE ÁMBITOS Y CATEGORÍAS COMPLETA -->
    <div id="modal-ambitos" class="modal">
        <div class="modal-content" style="max-width: 620px;">
            <span class="close-modal" onclick="cerrarModalAmbitos()">&times;</span>
            <h3>Gestión de Ámbitos y Categorías</h3>
            <!-- Alta de ámbitos principales. Ejecuta una captura síncrona/asíncrona por JS -->
            <form onsubmit="ejecutarAccionAmbito(event, this)" class="inline-form" style="margin-bottom: 25px; gap:8px;">
                <input type="hidden" name="accion" value="add_ambito">
                <input type="text" name="nombre_ambito" placeholder="Nuevo ámbito principal..." required style="flex:2;">
                <!-- Listado dinámico de colores provisto por el script JS al inicializar -->
                <select name="color_ambito" style="flex:1;" id="combo-colores-base"></select>
                <button type="submit" class="btn btn-primary">Crear</button>
            </form>
            <!-- Div que actuará como wrapper para inyectar recursivamente la lista completa de subcategorías -->
            <div class="ambitos-lista-gestion"></div>
        </div>
    </div>

    <!-- MODAL 3: FORMULARIO UNIFICADO PARA TAREAS (ALTA Y EDICIÓN) -->
    <div id="modal-tarea" class="modal">
        <div class="modal-content">
            <span class="close-modal" onclick="cerrarModal('modal-tarea')">&times;</span>
            <h3 id="modal-titulo">Nueva Tarea</h3>
            <form action="index.php" method="POST">
                <!-- Inputs ocultos mutables cambiados por JavaScript según se pulse "+ Nueva Tarea" o "Editar" -->
                <input type="hidden" name="accion" id="task-action" value="add_task">
                <input type="hidden" name="id" id="task-id" value="">
                
                <label>Descripción de la Actividad</label>
                <input type="text" name="actividad" id="task-actividad" required>
                
                <label>Ámbito Principal</label>
                <!-- Al cambiar el ámbito principal se filtran en cascada los subámbitos vinculados -->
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

    <!-- MODAL 4: HISTORIAL / REGISTRO DE TRABAJO DIARIO -->
    <div id="modal-historial" class="modal">
        <div class="modal-content">
            <span class="close-modal" onclick="cerrarModal('modal-historial')">&times;</span>
            <h3>Registrar Progreso Diario</h3>
            <form action="index.php" method="POST">
                <input type="hidden" name="accion" value="log_work">
                <input type="hidden" name="id" id="history-task-id" value="">
                
                <label>Fecha</label>
                <!-- Se preestablece por defecto el día de hoy en formato estándar ISO -->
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

    <!-- PASO DE DATOS PHP A JAVASCRIPT: Inyectamos el estado completo del backend en una constante global -->
    <script>const appData = <?php echo json_encode($data); ?>;</script>
    <!-- Cargamos la lógica del cliente encargada de renderizar el calendario, interactividad y temas -->
    <script src="js/scripts.js"></script>
</body>
</html>