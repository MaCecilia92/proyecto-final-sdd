// Interfaz de la conversación · F-COM-001, F-RES-001, F-CON-001
// ADR-002: el texto de usuario se asigna SOLO con textContent. Nada de innerHTML.
'use strict';

const URL_API = 'api/conversacion.php';
const LARGO_MAXIMO = { autor: 100, contenido: 1000 }; // RN-001, RN-002 (el servidor es la autoridad)

// ---------- API ----------

async function pedirConversacion() {
    const r = await fetch(URL_API, { headers: { Accept: 'application/json' } });
    const datos = await r.json();
    if (!datos.ok) throw new Error(datos.error?.mensaje || 'No se pudo cargar la conversación.');
    return datos.comentarios;
}

async function enviar(cuerpo) {
    const r = await fetch(URL_API, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
        body: JSON.stringify(cuerpo),
    });
    return r.json();
}

// ---------- Validación en el cliente (espejo de la spec 001 y la spec 002, solo para avisar antes) ----------
// D-22: misma regla que api/validacion.php. El servidor sigue siendo la autoridad.

const RE_EXTREMOS = /^[\s\p{Z}\p{Cf}]+|[\s\p{Z}\p{Cf}]+$/gu; // D-19
const RE_VISIBLE = /[\p{L}\p{N}\p{P}\p{S}]/u;                 // D-18
const RE_CONTROL = /[^\P{Cc}\n\r\t]/u;                         // D-20
const RE_SOLO_ESPACIOS_ASCII = /^[ \t\n\r\v]*$/;               // D-21

function validarTexto(valor, campo, nombre) {
    if (RE_SOLO_ESPACIOS_ASCII.test(valor)) return { campo, mensaje: `El ${nombre} es obligatorio.` };
    const recortado = valor.replace(RE_EXTREMOS, '');
    if (!RE_VISIBLE.test(recortado)) return { campo, mensaje: `El ${nombre} no puede tener solo espacios o caracteres invisibles.` };
    if (RE_CONTROL.test(recortado)) return { campo, mensaje: `El ${nombre} tiene caracteres no permitidos.` };
    if ([...recortado].length > LARGO_MAXIMO[campo]) return { campo, mensaje: `El ${nombre} puede tener hasta ${LARGO_MAXIMO[campo]} caracteres.` };
    return null;
}

function validarCampos(autor, contenido) {
    return validarTexto(autor, 'autor', 'nombre') || validarTexto(contenido, 'contenido', 'texto');
}

// ---------- Dibujo (ADR-002) ----------

function crear(etiqueta, clase, texto) {
    const nodo = document.createElement(etiqueta);
    if (clase) nodo.className = clase;
    if (texto !== undefined) nodo.textContent = texto;
    return nodo;
}

function formatearFecha(texto) {
    const fecha = new Date(texto.replace(' ', 'T'));
    if (Number.isNaN(fecha.getTime())) return texto;
    return fecha.toLocaleString('es-AR', { day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' });
}

function dibujarCabecera(autor, creadoEn) {
    const cabecera = crear('div', 'cabecera');
    cabecera.append(crear('span', 'autor', autor));
    const fecha = crear('time', 'fecha', formatearFecha(creadoEn));
    fecha.dateTime = creadoEn.replace(' ', 'T');
    cabecera.append(fecha);
    return cabecera;
}

// Spec 003: nivel 1 = responde a un comentario; nivel 2 = responde a una respuesta (máximo).
function dibujarRespuesta(respuesta, nivel) {
    const item = crear('li', `respuesta nivel-${nivel}`);
    item.dataset.id = respuesta.id;
    item.append(dibujarCabecera(respuesta.autor, respuesta.creado_en));
    item.append(crear('p', 'contenido', respuesta.contenido));

    if (nivel === 1) {
        const hijas = crear('ul', 'respuestas respuestas-nivel-2');
        hijas.setAttribute('aria-label', `Respuestas a ${respuesta.autor}`);
        (respuesta.respuestas || []).forEach((r) => hijas.append(dibujarRespuesta(r, 2))); // RN-ANI-004
        item.append(hijas);

        const boton = crear('button', 'boton boton-enlace', 'Responder');
        boton.type = 'button';
        boton.setAttribute('aria-label', `Responder a ${respuesta.autor}`);
        boton.addEventListener('click', () => abrirFormularioRespuesta(item, respuesta.comentario_id, respuesta.id, boton));
        item.append(boton);
    }
    // RF-ANI-007: en el nivel 2 no se ofrece «Responder».
    return item;
}

function dibujarComentario(comentario) {
    const tarjeta = crear('article', 'comentario');
    tarjeta.dataset.id = comentario.id;
    tarjeta.append(dibujarCabecera(comentario.autor, comentario.creado_en));
    tarjeta.append(crear('p', 'contenido', comentario.contenido));

    const lista = crear('ul', 'respuestas');
    lista.setAttribute('aria-label', 'Respuestas');
    comentario.respuestas.forEach((r) => lista.append(dibujarRespuesta(r, 1))); // RN-007: ya vienen en orden
    tarjeta.append(lista);

    const botonResponder = crear('button', 'boton boton-enlace', 'Responder');
    botonResponder.type = 'button';
    botonResponder.addEventListener('click', () => abrirFormularioRespuesta(tarjeta, comentario.id, null, botonResponder));
    tarjeta.append(botonResponder);
    return tarjeta;
}

function dibujarConversacion(comentarios) {
    const contenedor = document.getElementById('conversacion');
    const totalRespuestas = comentarios.reduce(
        (n, c) => n + c.respuestas.reduce((m, r) => m + 1 + (r.respuestas || []).length, 0), 0);
    document.getElementById('cantidad').textContent =
        `(${comentarios.length}${totalRespuestas ? ` · ${totalRespuestas} respuestas` : ''})`;

    if (comentarios.length === 0) {
        contenedor.replaceChildren(crear('p', 'estado', 'Todavía no hay comentarios. ¡Escribí el primero!'));
        return;
    }
    contenedor.replaceChildren(...comentarios.map(dibujarComentario));
}

async function recargar() {
    try {
        dibujarConversacion(await pedirConversacion());
    } catch (e) {
        document.getElementById('conversacion').replaceChildren(crear('p', 'estado error', 'No se pudieron cargar los comentarios.'));
    }
}

// ---------- Avisos y contador ----------

function mostrarAviso(form, mensaje, tipo) {
    const aviso = form.querySelector('.aviso');
    aviso.textContent = mensaje;
    aviso.className = `aviso aviso-${tipo}`;
    aviso.hidden = false;
}

function marcarCampo(form, campo) {
    form.querySelectorAll('[aria-invalid]').forEach((n) => n.removeAttribute('aria-invalid'));
    const nodo = campo && form.querySelector(`[name="${campo}"]`);
    if (nodo) {
        nodo.setAttribute('aria-invalid', 'true');
        nodo.focus();
    }
}

function conectarContador(textarea, salida) {
    const actualizar = () => { salida.textContent = `${[...textarea.value].length} / ${LARGO_MAXIMO.contenido}`; };
    textarea.addEventListener('input', actualizar);
    actualizar();
}

// ---------- Envío común a comentario y respuesta ----------

async function enviarFormulario(form, armarCuerpo, alTerminar) {
    const autor = form.elements.autor.value;
    const contenido = form.elements.contenido.value;
    const error = validarCampos(autor, contenido);
    if (error) {
        mostrarAviso(form, error.mensaje, 'error');
        marcarCampo(form, error.campo);
        return;
    }
    const boton = form.querySelector('button[type="submit"]');
    boton.disabled = true;
    try {
        const r = await enviar(armarCuerpo(autor, contenido));
        if (r.ok) {
            await alTerminar();
        } else {
            mostrarAviso(form, r.error?.mensaje || 'No se pudo publicar.', 'error');
            marcarCampo(form, r.error?.campo);
        }
    } catch (e) {
        mostrarAviso(form, 'Error de conexión. Probá de nuevo.', 'error');
    } finally {
        boton.disabled = false;
    }
}

// ---------- Responder (F-RES-001) ----------

// respuestaPadreId === null → nivel 1 (responde al comentario); si no, nivel 2 (spec 003).
function abrirFormularioRespuesta(contenedor, comentarioId, respuestaPadreId, botonResponder) {
    if (contenedor.querySelector(':scope > .formulario-respuesta')) return;
    const form = document.getElementById('plantilla-respuesta').content.firstElementChild.cloneNode(true);

    // Asociar etiquetas con campos (ids únicos por destino).
    const destino = respuestaPadreId === null ? `c${comentarioId}` : `r${respuestaPadreId}`;
    form.querySelectorAll('.campo').forEach((campo) => {
        const control = campo.querySelector('input, textarea');
        control.id = `respuesta-${destino}-${control.name}`;
        campo.querySelector('label').htmlFor = control.id;
    });

    form.querySelector('[data-cancelar]').addEventListener('click', () => {
        form.remove();
        botonResponder.hidden = false;
        botonResponder.focus();
    });
    form.addEventListener('submit', (ev) => {
        ev.preventDefault();
        enviarFormulario(
            form,
            (autor, contenido) => {
                const cuerpo = { accion: 'publicar_respuesta', comentario_id: comentarioId, autor, contenido };
                if (respuestaPadreId !== null) cuerpo.respuesta_padre_id = respuestaPadreId;
                return cuerpo;
            },
            recargar,
        );
    });

    botonResponder.hidden = true;
    contenedor.append(form);
    form.elements.autor.focus();
}

// ---------- Publicar (F-COM-001) ----------

function iniciar() {
    const form = document.getElementById('form-comentario');
    conectarContador(document.getElementById('comentario-contenido'), document.querySelector('[data-contador-de="comentario-contenido"]'));
    form.addEventListener('submit', (ev) => {
        ev.preventDefault();
        enviarFormulario(
            form,
            (autor, contenido) => ({ accion: 'publicar_comentario', autor, contenido }),
            async () => {
                form.elements.contenido.value = '';
                form.elements.contenido.dispatchEvent(new Event('input'));
                marcarCampo(form, null);
                mostrarAviso(form, 'Comentario publicado.', 'ok');
                await recargar();
            },
        );
    });
    recargar();
}

document.addEventListener('DOMContentLoaded', iniciar);
