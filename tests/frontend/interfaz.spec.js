// Tests de navegador de la interfaz (job `frontend`). Cada test lleva el ID del criterio que
// verifica; la auditoría de trazabilidad los cuenta igual que a los de tests/casos_*.php.
const { test, expect } = require('@playwright/test');
const { simularApi, comentario, respuesta } = require('./api-simulada');

const NBSP = ' ';
const ZWSP = '​';
const BOM = '﻿';
const CAMPANA = '\u0007';

const HILO = [
    comentario(1, 'María', '¿Cuándo es la entrega final?', [
        respuesta(10, 1, null, 'Juan', 'Creo que el viernes.', [
            respuesta(20, 1, 10, 'Ana', 'Confirmo: viernes a las 18.'),
        ]),
    ]),
];

async function abrir(page, conversacion = HILO) {
    const api = await simularApi(page, conversacion);
    await page.goto('/index.html');
    await expect(page.locator('#conversacion .estado, article.comentario').first()).toBeVisible();
    return api;
}

test('CA-ANI-11 el nivel 1 muestra «Responder» y el nivel 2 no', async ({ page }) => {
    await abrir(page);
    const nivel1 = page.locator('li.respuesta.nivel-1');
    const nivel2 = page.locator('li.respuesta.nivel-2');

    await expect(nivel1).toHaveCount(1);
    await expect(nivel1.getByRole('button', { name: 'Responder a Juan' })).toBeVisible();

    await expect(nivel2).toHaveCount(1);
    await expect(nivel1.locator('li.respuesta.nivel-2')).toHaveCount(1); // S1 está dentro de R1
    await expect(nivel2.getByRole('button')).toHaveCount(0);           // y no tiene «Responder»
});

test('CA-ANI-11 responder a una respuesta envía respuesta_padre_id y la dibuja adentro', async ({ page }) => {
    const api = await abrir(page);
    const r1 = page.locator('li.respuesta.nivel-1').first();
    await r1.getByRole('button', { name: 'Responder a Juan' }).click();
    await r1.getByLabel('Tu nombre', { exact: true }).fill('Sol');
    await r1.getByLabel('Respuesta', { exact: true }).fill('¡Coincido!');
    await r1.getByRole('button', { name: 'Responder', exact: true }).click();

    await expect(page.locator('li.respuesta.nivel-2')).toHaveCount(2);
    expect(api.posts).toEqual([
        { accion: 'publicar_respuesta', comentario_id: 1, respuesta_padre_id: 10, autor: 'Sol', contenido: '¡Coincido!' },
    ]);
});

for (const [nombre, contenido, aviso] of [
    ['espacios duros', NBSP + NBSP + NBSP, 'El texto no puede tener solo espacios o caracteres invisibles.'],
    ['espacios de ancho cero y BOM', ZWSP + BOM + ZWSP, 'El texto no puede tener solo espacios o caracteres invisibles.'],
    ['un carácter de control', 'Hola' + CAMPANA, 'El texto tiene caracteres no permitidos.'],
]) {
    test(`CA-VAL-14 comentario con ${nombre}: avisa y no envía el pedido`, async ({ page }) => {
        const api = await abrir(page);
        const form = page.locator('#form-comentario');
        await form.getByLabel('Nombre').fill('María');
        await form.getByLabel('Comentario').fill(contenido);
        await form.getByRole('button', { name: 'Publicar' }).click();

        await expect(form.locator('.aviso')).toHaveText(aviso);
        await expect(form.getByLabel('Comentario')).toHaveAttribute('aria-invalid', 'true');
        expect(api.posts).toHaveLength(0);
    });
}

test('CA-VAL-14 autor de espacios duros: marca el nombre y no envía el pedido', async ({ page }) => {
    const api = await abrir(page);
    const form = page.locator('#form-comentario');
    await form.getByLabel('Nombre').fill(NBSP + NBSP);
    await form.getByLabel('Comentario').fill('Hola');
    await form.getByRole('button', { name: 'Publicar' }).click();

    await expect(form.locator('.aviso')).toHaveText('El nombre no puede tener solo espacios o caracteres invisibles.');
    await expect(form.getByLabel('Nombre')).toHaveAttribute('aria-invalid', 'true');
    expect(api.posts).toHaveLength(0);
});

test('CA-VAL-14 respuesta de nivel 2 invisible: avisa y no envía el pedido', async ({ page }) => {
    const api = await abrir(page);
    const r1 = page.locator('li.respuesta.nivel-1').first();
    await r1.getByRole('button', { name: 'Responder a Juan' }).click();
    await r1.getByLabel('Tu nombre', { exact: true }).fill('Sol');
    await r1.getByLabel('Respuesta', { exact: true }).fill(ZWSP + ZWSP);
    await r1.getByRole('button', { name: 'Responder', exact: true }).click();

    await expect(r1.locator('.formulario-respuesta .aviso')).toHaveText('El texto no puede tener solo espacios o caracteres invisibles.');
    expect(api.posts).toHaveLength(0);
});

test('CA-VAL-14 un texto válido con invisibles en los extremos sí se envía', async ({ page }) => {
    const api = await abrir(page);
    const form = page.locator('#form-comentario');
    await form.getByLabel('Nombre').fill('María');
    await form.getByLabel('Comentario').fill(NBSP + '¡Esto sí se publica!' + ZWSP);
    await form.getByRole('button', { name: 'Publicar' }).click();

    await expect(form.locator('.aviso')).toHaveText('Comentario publicado.');
    expect(api.posts).toHaveLength(1);
});

test('CA-CON-02 el HTML de un comentario se muestra como texto y no se ejecuta', async ({ page }) => {
    const dialogos = [];
    page.on('dialog', (d) => { dialogos.push(d.message()); d.dismiss(); });
    await abrir(page, [
        comentario(1, '<i>Ana</i>', '<img src=x onerror=alert(1)> <script>alert(2)</script>', [
            respuesta(10, 1, null, '<b>Leo</b>', '<b>negrita</b>'),
        ]),
    ]);

    const tarjeta = page.locator('article.comentario').first();
    await expect(tarjeta.locator('> .contenido')).toHaveText('<img src=x onerror=alert(1)> <script>alert(2)</script>');
    await expect(tarjeta.locator('.autor').first()).toHaveText('<i>Ana</i>');
    await expect(tarjeta.locator('img, script, i, b')).toHaveCount(0);
    expect(dialogos).toEqual([]);
});
