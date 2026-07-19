/* ==========================================================================
   1. VARIABLES GLOBALES Y CONFIGURACIÓN INICIAL
   ========================================================================== */

// Estado del calendario (inicializado con la fecha real del sistema)
let mesActual = new Date().getMonth();      // 0 = Enero, 11 = Diciembre
let añoActual = new Date().getFullYear();    // Año de 4 dígitos (ej: 2026)

// Bandera de control para recargar la página solo si hubo mutaciones en los ámbitos
let huboCambiosEnAmbitos = false;

// Mapeo de meses en español para la cabecera del calendario
const nombresMeses = [
    "Enero", "Febrero", "Marzo", "Abril", "Mayo", "Junio", 
    "Julio", "Agosto", "Septiembre", "Octubre", "Noviembre", "Diciembre"
];

// Diccionario de traducción para las clases de color definidas en el styles.css
const paletaColoresCozy = {
    "sage": "Sauce",
    "rose": "Rosa Viejo",
    "gold": "Dorado Arena",
    "blue": "Brisa Azul",
    "lavender": "Lavanda",
    "terracotta": "Terracota"
};

/* Disparador inicial cuando el árbol DOM está completamente cargado */
document.addEventListener("DOMContentLoaded", function() {
    // Recupera el tema preferido del usuario o aplica 'green' (Verde Sauce) por defecto
    const temaGuardado = localStorage.getItem('cozy-theme') || 'green';
    setTheme(temaGuardado);             // Aplica los estilos correspondientes
    generarCalendarioCozy();           // Construye el grid del mes actual
    poblarSelectoresDeColorBases();    // Llena los selects con la paleta de colores
});

/* ==========================================================================
   2. GESTIÓN DE TEMAS VISUALES
   ========================================================================== */

/* Alterna la visibilidad del menú desplegable de temas */
function toggleThemeDropdown() {
    const menu = document.getElementById('theme-dropdown-menu');
    menu.style.display = (menu.style.display === 'block') ? 'none' : 'block';
}

/* Modifica el atributo en el body para que el CSS cambie las variables de color */
function setTheme(nombreTema) {
    document.body.setAttribute('data-theme', nombreTema);
    localStorage.setItem('cozy-theme', nombreTema); // Persistencia local
}

/* Evento global: Cierra el menú de temas si el usuario hace clic fuera de él */
window.addEventListener('click', function(e) {
    if (!e.target.matches('.theme-btn')) {
        const menu = document.getElementById('theme-dropdown-menu');
        if (menu && menu.style.display === 'block') {
            menu.style.display = 'none';
        }
    }
});

/* Llena dinámicamente el selector de colores al crear un nuevo ámbito */
function poblarSelectoresDeColorBases() {
    const selector = document.getElementById('combo-colores-base');
    if (!selector) return;
    
    let html = "";
    Object.keys(paletaColoresCozy).forEach(key => {
        html += `<option value="${key}">${paletaColoresCozy[key]}</option>`;
    });
    selector.innerHTML = html;
}

/* ==========================================================================
   3. GESTIÓN ASÍNCRONA DE ÁMBITOS Y SUBÁMBITOS (AJAX)
   ========================================================================== */

/* Envía formularios de ámbitos mediante Fetch API sin recargar toda la ventana */
function ejecutarAccionAmbito(event, formulario) {
    event.preventDefault(); // Detiene el envío síncrono clásico
    
    const formData = new FormData(formulario);
    formData.append('ajax', '1'); // Bandera para que index.php sepa que es una petición asíncrona

    fetch('index.php', { method: 'POST', body: formData })
    .then(res => res.json())
    .then(resData => {
        if (resData.status === 'success') {
            // Actualiza la estructura de datos en memoria (inyectada previamente en el HTML)
            appData.ambitos = resData.data.ambitos;
            appData.tareas = resData.data.tareas;
            
            huboCambiosEnAmbitos = true;    // Agenda la recarga obligatoria al cerrar el modal
            renderizarGestionAmbitosHtml(); // Vuelve a dibujar la lista actualizada de ámbitos
        }
    })
    .catch(err => console.error("Error procesando ámbito:", err));
}

/* Abre el modal administrador de categorías */
function abrirModalAmbitos() {
    huboCambiosEnAmbitos = false; // Resetea la bandera de recarga
    renderizarGestionAmbitosHtml();
    document.getElementById('modal-ambitos').style.display = "block";
}

/* Cierra el modal y refresca la UI si el usuario modificó la estructura de ámbitos */
function cerrarModalAmbitos() {
    document.getElementById('modal-ambitos').style.display = "none";
    if (huboCambiosEnAmbitos) window.location.reload();
}

/* Generador dinámico de HTML para la lista interna del administrador de ámbitos */
function renderizarGestionAmbitosHtml() {
    const contenedor = document.querySelector('.ambitos-lista-gestion');
    if (!contenedor) return;

    // Genera las opciones reutilizables para los dropdowns de color de los subámbitos
    let comboColoresOpciones = "";
    Object.keys(paletaColoresCozy).forEach(k => {
        comboColoresOpciones += `<option value="${k}">${paletaColoresCozy[k]}</option>`;
    });

    let html = "";
    // Itera sobre el objeto global appData.ambitos enviado desde PHP
    Object.keys(appData.ambitos).forEach(amb => {
        const info = appData.ambitos[amb];
        const colorAmb = info.color || 'sage';
        const subs = info.subambitos || [];

        html += `
        <div class="ambito-item-card">
            <!-- Fila Principal: Título del ámbito y botón de eliminación -->
            <div class="ambito-main-row">
                <span class="tag-ambito palette-${colorAmb}">${amb}</span>
                <form onsubmit="ejecutarAccionAmbito(event, this)" style="margin:0;">
                    <input type="hidden" name="accion" value="delete_ambito">
                    <input type="hidden" name="nombre_ambito" value="${amb}">
                    <button type="submit" class="btn-link-danger">🗑️ Eliminar</button>
                </form>
            </div>
            
            <!-- Bloque de Subámbitos vinculados -->
            <div class="subambitos-box">
                <div class="subambitos-lista-pills">
                    ${subs.map((sub, idx) => `
                        <span class="subambito-pill tag-subambito palette-${sub.color || 'sage'}">
                            ${sub.nombre}
                            <!-- Formulario inline para eliminar el subámbito mediante su índice -->
                            <form onsubmit="ejecutarAccionAmbito(event, this)" style="display:inline; margin-left:6px;">
                                <input type="hidden" name="accion" value="delete_subambito">
                                <input type="hidden" name="parent_ambito" value="${amb}">
                                <input type="hidden" name="subambito_index" value="${idx}">
                                <button type="submit" style="background:none; border:none; color:inherit; cursor:pointer; font-size:0.75rem; font-weight:bold; padding:0 2px;">✕</button>
                            </form>
                        </span>
                    `).join('')}
                </div>
                
                <!-- Formulario para añadir un nuevo subámbito directamente a este bloque -->
                <form onsubmit="ejecutarAccionAmbito(event, this)" style="margin-top:5px; display:flex; gap:6px;">
                    <input type="hidden" name="accion" value="add_subambito">
                    <input type="hidden" name="parent_ambito" value="${amb}">
                    <input type="text" name="nombre_subambito" placeholder="Nuevo subámbito..." required style="padding:5px; font-size:0.85rem; flex:2;">
                    <select name="color_subambito" style="padding:5px; font-size:0.85rem; flex:1; background:#fff; border-radius:6px; border:1px solid var(--border-soft);">
                        ${comboColoresOpciones}
                    </select>
                    <button type="submit" class="btn btn-primary" style="padding:4px 12px; font-size:0.85rem;">+</button>
                </form>
            </div>
        </div>`;
    });
    contenedor.innerHTML = html;
}

/* ==========================================================================
   4. CONTROL INTEGRAL DE MODALES (TAREAS HISTORIAL)
   ========================================================================== */

/* Configura y abre el modal de tareas tanto para inserción como para edición */
function abrirModalTask(modo, data = null) {
    const modal = document.getElementById('modal-tarea');
    const titulo = document.getElementById('modal-titulo');
    const action = document.getElementById('task-action');
    const idField = document.getElementById('task-id');
    const actividadField = document.getElementById('task-actividad');
    const ambitoSelect = document.getElementById('task-ambito');

    // Re-pobla el select de ámbitos para asegurar reflejar cambios recientes
    ambitoSelect.innerHTML = "";
    Object.keys(appData.ambitos).forEach(amb => {
        let opt = document.createElement('option');
        opt.value = amb; 
        opt.innerText = amb;
        ambitoSelect.appendChild(opt);
    });

    if (modo === 'add') {
        titulo.innerText = "Nueva Tarea"; 
        action.value = "add_task";
        idField.value = ""; 
        actividadField.value = "";
        document.getElementById('task-estado').value = "Pendiente";
        actualizarDropdownSubambitos(); // Limpia y ajusta subámbitos correspondientes
    } 
    else if (modo === 'edit' && data) {
        titulo.innerText = "Modificar Tarea"; 
        action.value = "edit_task";
        idField.value = data.id; 
        actividadField.value = data.actividad;
        ambitoSelect.value = data.pertenece_a;
        
        actualizarDropdownSubambitos(); // Carga los subámbitos del ámbito asignado
        document.getElementById('task-subambito').value = data.subambito || "";
        document.getElementById('task-estado').value = data.estado;
    }
    modal.style.display = "block";
}

/* Escucha el cambio de ámbito en la tarea para re-poblar los subámbitos correspondientes */
function actualizarDropdownSubambitos() {
    const ambitoSeleccionado = document.getElementById('task-ambito').value;
    const subambitoSelect = document.getElementById('task-subambito');
    subambitoSelect.innerHTML = "<option value=''>-- Ninguno --</option>";

    // Si el ámbito existe y tiene subámbitos, los añade como nodos option
    if (appData.ambitos[ambitoSeleccionado] && appData.ambitos[ambitoSeleccionado].subambitos) {
        appData.ambitos[ambitoSeleccionado].subambitos.forEach(sub => {
            let opt = document.createElement('option');
            opt.value = sub.nombre; 
            opt.innerText = sub.nombre;
            subambitoSelect.appendChild(opt);
        });
    }
}

/* Abre el modal para añadir comentarios/avances históricos a una tarea */
function abrirModalHistorial(taskId) {
    document.getElementById('history-task-id').value = taskId;
    document.getElementById('modal-historial').style.display = "block";
}

/* Cierre genérico por ID */
function cerrarModal(id) { 
    document.getElementById(id).style.display = "none"; 
}

/* Manejador de clics globales para cerrar modales al presionar la zona oscura (afuera) */
window.onclick = function(event) {
    if (event.target.id === 'modal-ambitos') {
        cerrarModalAmbitos();
    } else if (event.target.classList.contains('modal')) {
        event.target.style.display = "none";
    }
}

/* ==========================================================================
   5. LÓGICA GENERAL Y RENDERIZADO DEL CALENDARIO COZY
   ========================================================================== */

/* Control de paginación del calendario (Avanzar/Retroceder mes) */
function cambiarMes(direccion) {
    mesActual += direccion;
    if (mesActual > 11) { 
        mesActual = 0; 
        añoActual++; 
    }
    else if (mesActual < 0) { 
        mesActual = 11; 
        añoActual--; 
    }
    generarCalendarioCozy();
}

/* Construye la matriz de días mapeando eventos y bitácoras */
function generarCalendarioCozy() {
    const contenedor = document.getElementById('calendario-contenedor');
    if (!contenedor) return;
    
    // Setea el título del mes en la cabecera
    document.getElementById('mes-año-titulo').innerText = `${nombresMeses[mesActual]} ${añoActual}`;

    // Obtiene la fecha de hoy formateada en formato String ISO (YYYY-MM-DD) para comparaciones directas
    const hoyObj = new Date();
    const hoyIsoStr = `${hoyObj.getFullYear()}-${(hoyObj.getMonth() + 1).toString().padStart(2, '0')}-${hoyObj.getDate().toString().padStart(2, '0')}`;

    // Extrae y aisla las fechas puras de los eventos programados
    const fechasEventos = appData.eventos.map(e => e.fecha_hora.split('T')[0]);
    
    // Recorre el árbol de tareas para extraer los días que contienen logs en su historial
    const fechasHistorial = [];
    appData.tareas.forEach(t => { 
        if(t.historial) t.historial.forEach(h => fechasHistorial.push(h.fecha)); 
    });

    // Inicia la estructura del Grid e inyecta los encabezados de los días de la semana
    let html = `<div class="calendar-grid">`;
    ['Do', 'Lu', 'Ma', 'Mi', 'Ju', 'Vi', 'Sá'].forEach(d => html += `<div class="calendar-day-header">${d}</div>`);

    // Calcula dónde empieza el día 1 del mes y cuántos días totales tiene
    const primerDiaIndex = new Date(añoActual, mesActual, 1).getDay();
    const totalDiasMes = new Date(añoActual, mesActual + 1, 0).getDate();

    // Inyecta celdas vacías de compensación para los días previos al inicio del mes
    for (let i = 0; i < primerDiaIndex; i++) html += `<div></div>`;

    // Bucle principal para dibujar cada día del mes actual
    for (let dia = 1; dia <= totalDiasMes; dia++) {
        const stringMes = (mesActual + 1).toString().padStart(2, '0');
        const stringDia = dia.toString().padStart(2, '0');
        const fechaIso = `${añoActual}-${stringMes}-${stringDia}`; // Cadena única del día iterado

        // Verificaciones de estado
        const tieneEvento = fechasEventos.includes(fechaIso);
        const tieneLog = fechasHistorial.includes(fechaIso);
        const esHoy = (fechaIso === hoyIsoStr);

        let claseEstilo = "";
        let dot = "";

        // Clasificación lógica que conecta directamente con los selectores del styles.css
        if (tieneEvento && tieneLog) { 
            claseEstilo = "has-both"; 
            dot = "•✦•"; 
        } else if (tieneEvento) { 
            claseEstilo = "has-event"; 
            dot = "✦"; 
        } else if (tieneLog) { 
            claseEstilo = "has-log"; 
            dot = "•"; 
        }
        
        // Añade el resalte del día de hoy si corresponde
        if (esHoy) claseEstilo += " is-today";

        html += `
            <div class="calendar-day ${claseEstilo}" onclick="verDetalleDia('${fechaIso}')">
                <span class="day-number">${dia}</span>
                <span class="day-dots">${dot}</span>
            </div>
        `;
    }
    html += `</div>`;
    contenedor.innerHTML = html;
}

/* ==========================================================================
   6. PANEL DE DETALLE DIARIO (BITÁCORA INTEGRADA)
   ========================================================================== */

/* Filtra y muestra en un modal interactivo todo lo acontecido en una fecha seleccionada */
function verDetalleDia(fechaIso) {
    const contenedorContenido = document.getElementById('detalle-dia-contenido');
    const [aaaa, mm, dd] = fechaIso.split('-');
    
    // Cambia el título del encabezado del modal a formato legible latino (DD/MM/YYYY)
    document.getElementById('detalle-dia-titulo').innerText = `Bitácora: ${dd}/${mm}/${aaaa}`;
    
    let htmlContenido = "";

    // 1. Filtrar e inyectar Eventos del día
    const eventosDelDia = appData.eventos.filter(e => e.fecha_hora.split('T')[0] === fechaIso);
    if(eventosDelDia.length > 0) {
        htmlContenido += `<h4>✦ Eventos Programados</h4><ul>`;
        eventosDelDia.forEach(e => {
            const hora = e.fecha_hora.split('T')[1] || "Todo el día";
            htmlContenido += `<li><strong>[${hora}]</strong> ${e.titulo}</li>`;
        });
        htmlContenido += `</ul>`;
    }

    // 2. Filtrar e inyectar Registros de Avances (Historiales de tareas)
    let logsEncontrados = [];
    appData.tareas.forEach(tarea => {
        if (tarea.historial) {
            tarea.historial.forEach(h => {
                if (h.fecha === fechaIso) {
                    logsEncontrados.push({
                        actividad: tarea.actividad,
                        ambito: tarea.pertenece_a,
                        subambito: tarea.subambito,
                        comentario: h.comentario
                    });
                }
            });
        }
    });

    if(logsEncontrados.length > 0) {
        htmlContenido += `<h4>• Avances Realizados</h4>`;
        logsEncontrados.forEach(log => {
            // Concatena ámbito y subámbito de forma prolija si existe este último
            let cat = log.ambito + (log.subambito ? ` / ${log.subambito}` : '');
            htmlContenido += `
                <div class="dia-bloque-info">
                    <span class="tag-ambito" style="font-size:0.75rem; margin-bottom:4px;">${cat}</span><br>
                    <strong>Tarea:</strong> ${log.actividad}<br>
                    <span style="color:var(--text-muted); font-style:italic;">"${log.comentario}"</span>
                </div>`;
        });
    }

    // 3. Fallback en caso de que el día esté completamente vacío
    if(eventosDelDia.length === 0 && logsEncontrados.length === 0) {
        htmlContenido = `<p style="color:var(--text-dark); opacity:0.6; text-align:center; padding:20px 0;">No hay registros este día.</p>`;
    }

    // Vuelca el HTML generado dentro del cuerpo del modal y lo despliega en pantalla
    contenedorContenido.innerHTML = htmlContenido;
    document.getElementById('modal-detalle-dia').style.display = "block";
}