let mesActual = new Date().getMonth();
let añoActual = new Date().getFullYear();
let huboCambiosEnAmbitos = false;

const nombresMeses = ["Enero", "Febrero", "Marzo", "Abril", "Mayo", "Junio", "Julio", "Agosto", "Septiembre", "Octubre", "Noviembre", "Diciembre"];

const paletaColoresCozy = {
    "sage": "Sauce 🌱",
    "rose": "Rosa Viejo 🌸",
    "gold": "Dorado Arena ✨",
    "blue": "Brisa Azul 🌊",
    "lavender": "Lavanda 🍇",
    "terracotta": "Terracota 🍁"
};

document.addEventListener("DOMContentLoaded", function() {
    const temaGuardado = localStorage.getItem('cozy-theme') || 'green';
    setTheme(temaGuardado);
    generarCalendarioCozy();
    poblarSelectoresDeColorBases();
});

function toggleThemeDropdown() {
    const menu = document.getElementById('theme-dropdown-menu');
    menu.style.display = (menu.style.display === 'block') ? 'none' : 'block';
}

function setTheme(nombreTema) {
    document.body.setAttribute('data-theme', nombreTema);
    localStorage.setItem('cozy-theme', nombreTema);
}

window.addEventListener('click', function(e) {
    if (!e.target.matches('.theme-btn')) {
        const menu = document.getElementById('theme-dropdown-menu');
        if (menu && menu.style.display === 'block') menu.style.display = 'none';
    }
});

function poblarSelectoresDeColorBases() {
    const selector = document.getElementById('combo-colores-base');
    if (!selector) return;
    let html = "";
    Object.keys(paletaColoresCozy).forEach(key => {
        html += `<option value="${key}">${paletaColoresCozy[key]}</option>`;
    });
    selector.innerHTML = html;
}

function ejecutarAccionAmbito(event, formulario) {
    event.preventDefault();
    const formData = new FormData(formulario);
    formData.append('ajax', '1');

    fetch('index.php', { method: 'POST', body: formData })
    .then(res => res.json())
    .then(resData => {
        if (resData.status === 'success') {
            appData.ambitos = resData.data.ambitos;
            appData.tareas = resData.data.tareas;
            huboCambiosEnAmbitos = true;
            renderizarGestionAmbitosHtml();
        }
    })
    .catch(err => console.error("Error procesando ámbito:", err));
}

function abrirModalAmbitos() {
    huboCambiosEnAmbitos = false;
    renderizarGestionAmbitosHtml();
    document.getElementById('modal-ambitos').style.display = "block";
}

function cerrarModalAmbitos() {
    document.getElementById('modal-ambitos').style.display = "none";
    if (huboCambiosEnAmbitos) window.location.reload();
}

function renderizarGestionAmbitosHtml() {
    const contenedor = document.querySelector('.ambitos-lista-gestion');
    if (!contenedor) return;

    let comboColoresOpciones = "";
    Object.keys(paletaColoresCozy).forEach(k => comboColoresOpciones += `<option value="${k}">${paletaColoresCozy[k]}</option>`);

    let html = "";
    Object.keys(appData.ambitos).forEach(amb => {
        const info = appData.ambitos[amb];
        const colorAmb = info.color || 'sage';
        const subs = info.subambitos || [];

        html += `
        <div class="ambito-item-card">
            <div class="ambito-main-row">
                <span class="tag-ambito palette-${colorAmb}">📁 ${amb}</span>
                <form onsubmit="ejecutarAccionAmbito(event, this)" style="margin:0;">
                    <input type="hidden" name="accion" value="delete_ambito">
                    <input type="hidden" name="nombre_ambito" value="${amb}">
                    <button type="submit" class="btn-link-danger">🗑️ Eliminar</button>
                </form>
            </div>
            <div class="subambitos-box">
                <div class="subambitos-lista-pills">
                    ${subs.map((sub, idx) => `
                        <span class="subambito-pill tag-subambito palette-${sub.color || 'sage'}">
                            ${sub.nombre}
                            <form onsubmit="ejecutarAccionAmbito(event, this)" style="display:inline; margin-left:6px;">
                                <input type="hidden" name="accion" value="delete_subambito">
                                <input type="hidden" name="parent_ambito" value="${amb}">
                                <input type="hidden" name="subambito_index" value="${idx}">
                                <button type="submit" style="background:none; border:none; color:inherit; cursor:pointer; font-size:0.75rem; font-weight:bold; padding:0 2px;">✕</button>
                            </form>
                        </span>
                    `).join('')}
                </div>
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

function abrirModalTask(modo, data = null) {
    const modal = document.getElementById('modal-tarea');
    const titulo = document.getElementById('modal-titulo');
    const action = document.getElementById('task-action');
    const idField = document.getElementById('task-id');
    const actividadField = document.getElementById('task-actividad');
    const ambitoSelect = document.getElementById('task-ambito');

    ambitoSelect.innerHTML = "";
    Object.keys(appData.ambitos).forEach(amb => {
        let opt = document.createElement('option');
        opt.value = amb; opt.innerText = amb;
        ambitoSelect.appendChild(opt);
    });

    if (modo === 'add') {
        titulo.innerText = "Nueva Tarea"; action.value = "add_task";
        idField.value = ""; actividadField.value = "";
        document.getElementById('task-estado').value = "Pendiente";
        actualizarDropdownSubambitos();
    } else if (modo === 'edit' && data) {
        titulo.innerText = "Modificar Tarea"; action.value = "edit_task";
        idField.value = data.id; actividadField.value = data.actividad;
        ambitoSelect.value = data.pertenece_a;
        actualizarDropdownSubambitos();
        document.getElementById('task-subambito').value = data.subambito || "";
        document.getElementById('task-estado').value = data.estado;
    }
    modal.style.display = "block";
}

function actualizarDropdownSubambitos() {
    const ambitoSeleccionado = document.getElementById('task-ambito').value;
    const subambitoSelect = document.getElementById('task-subambito');
    subambitoSelect.innerHTML = "<option value=''>-- Ninguno --</option>";

    if (appData.ambitos[ambitoSeleccionado] && appData.ambitos[ambitoSeleccionado].subambitos) {
        appData.ambitos[ambitoSeleccionado].subambitos.forEach(sub => {
            let opt = document.createElement('option');
            opt.value = sub.nombre; opt.innerText = sub.nombre;
            subambitoSelect.appendChild(opt);
        });
    }
}

function abrirModalHistorial(taskId) {
    document.getElementById('history-task-id').value = taskId;
    document.getElementById('modal-historial').style.display = "block";
}

function cerrarModal(id) { document.getElementById(id).style.display = "none"; }

window.onclick = function(event) {
    if (event.target.id === 'modal-ambitos') cerrarModalAmbitos();
    else if (event.target.classList.contains('modal')) event.target.style.display = "none";
}

function cambiarMes(direccion) {
    mesActual += direccion;
    if (mesActual > 11) { mesActual = 0; añoActual++; }
    else if (mesActual < 0) { mesActual = 11; añoActual--; }
    generarCalendarioCozy();
}

function generarCalendarioCozy() {
    const contenedor = document.getElementById('calendario-contenedor');
    if (!contenedor) return;
    
    document.getElementById('mes-año-titulo').innerText = `${nombresMeses[mesActual]} ${añoActual}`;

    const hoyObj = new Date();
    const hoyIsoStr = `${hoyObj.getFullYear()}-${(hoyObj.getMonth() + 1).toString().padStart(2, '0')}-${hoyObj.getDate().toString().padStart(2, '0')}`;

    const fechasEventos = appData.eventos.map(e => e.fecha_hora.split('T')[0]);
    const fechasHistorial = [];
    appData.tareas.forEach(t => { if(t.historial) t.historial.forEach(h => fechasHistorial.push(h.fecha)); });

    let html = `<div class="calendar-grid">`;
    ['Do', 'Lu', 'Ma', 'Mi', 'Ju', 'Vi', 'Sá'].forEach(d => html += `<div class="calendar-day-header">${d}</div>`);

    const primerDiaIndex = new Date(añoActual, mesActual, 1).getDay();
    const totalDiasMes = new Date(añoActual, mesActual + 1, 0).getDate();

    for (let i = 0; i < primerDiaIndex; i++) html += `<div></div>`;

    for (let dia = 1; dia <= totalDiasMes; dia++) {
        const stringMes = (mesActual + 1).toString().padStart(2, '0');
        const stringDia = dia.toString().padStart(2, '0');
        const fechaIso = `${añoActual}-${stringMes}-${stringDia}`;

        const tieneEvento = fechasEventos.includes(fechaIso);
        const tieneLog = fechasHistorial.includes(fechaIso);
        const esHoy = (fechaIso === hoyIsoStr);

        let claseEstilo = "";
        let dot = "";

        if (tieneEvento && tieneLog) { claseEstilo = "has-both"; dot = "•✦•"; }
        else if (tieneEvento) { claseEstilo = "has-event"; dot = "✦"; }
        else if (tieneLog) { claseEstilo = "has-log"; dot = "•"; }
        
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

function verDetalleDia(fechaIso) {
    const contenedorContenido = document.getElementById('detalle-dia-contenido');
    const [aaaa, mm, dd] = fechaIso.split('-');
    document.getElementById('detalle-dia-titulo').innerText = `Bitácora: ${dd}/${mm}/${aaaa}`;
    
    let htmlContenido = "";
    const eventosDelDia = appData.eventos.filter(e => e.fecha_hora.split('T')[0] === fechaIso);
    if(eventosDelDia.length > 0) {
        htmlContenido += `<h4>✦ Eventos Programados</h4><ul>`;
        eventosDelDia.forEach(e => {
            const hora = e.fecha_hora.split('T')[1] || "Todo el día";
            htmlContenido += `<li><strong>[${hora}]</strong> ${e.titulo}</li>`;
        });
        htmlContenido += `</ul>`;
    }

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
            let cat = log.ambito + (log.subambito ? ` / ${log.subambito}` : '');
            htmlContenido += `
                <div class="dia-bloque-info">
                    <span class="tag-ambito" style="font-size:0.75rem; margin-bottom:4px;">${cat}</span><br>
                    <strong>Tarea:</strong> ${log.actividad}<br>
                    <span style="color:var(--text-muted); font-style:italic;">"${log.comentario}"</span>
                </div>`;
        });
    }

    if(eventosDelDia.length === 0 && logsEncontrados.length === 0) {
        htmlContenido = `<p style="color:var(--text-dark); opacity:0.6; text-align:center; padding:20px 0;">No hay registros este día.</p>`;
    }

    contenedorContenido.innerHTML = htmlContenido;
    document.getElementById('modal-detalle-dia').style.display = "block";
}