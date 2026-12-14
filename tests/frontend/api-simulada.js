// API simulada para los tests del front. Responde con la forma exacta del contrato
// (specs/001-conversacion/design.md §4 y specs/003-respuestas-anidadas/design.md §3).
// Si el contrato cambia, esto cambia en el mismo PR (docs/plan-orquestacion.md).

const FECHA = '2026-12-14 15:00:00';

function comentario(id, autor, contenido, respuestas = []) {
    return { id, autor, contenido, creado_en: FECHA, respuestas };
}

function respuesta(id, comentario_id, respuesta_padre_id, autor, contenido, respuestas = []) {
    return { id, comentario_id, respuesta_padre_id, autor, contenido, creado_en: FECHA, respuestas };
}

/**
 * Intercepta api/conversacion.php en la página.
 * @returns {{ posts: object[] }} cuerpos de los POST recibidos, para comprobar si salió un pedido.
 */
async function simularApi(page, conversacionInicial) {
    const estado = { posts: [], comentarios: structuredClone(conversacionInicial) };
    let siguienteId = 1000;

    await page.route('**/api/conversacion.php', async (route) => {
        const pedido = route.request();
        if (pedido.method() === 'GET') {
            return route.fulfill({ status: 200, json: { ok: true, comentarios: estado.comentarios } });
        }
        const cuerpo = pedido.postDataJSON();
        estado.posts.push(cuerpo);
        const id = siguienteId++;
        if (cuerpo.accion === 'publicar_comentario') {
            estado.comentarios.unshift(comentario(id, cuerpo.autor.trim(), cuerpo.contenido.trim()));
        } else if (cuerpo.accion === 'publicar_respuesta') {
            const c = estado.comentarios.find((x) => x.id === cuerpo.comentario_id);
            const nueva = respuesta(id, cuerpo.comentario_id, cuerpo.respuesta_padre_id ?? null, cuerpo.autor.trim(), cuerpo.contenido.trim());
            if (nueva.respuesta_padre_id === null) c.respuestas.push(nueva);
            else c.respuestas.find((r) => r.id === nueva.respuesta_padre_id).respuestas.push(nueva);
        }
        return route.fulfill({ status: 201, json: { ok: true, id } });
    });
    return estado;
}

module.exports = { simularApi, comentario, respuesta };
