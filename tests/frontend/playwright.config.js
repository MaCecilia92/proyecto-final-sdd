// Tests de navegador del front (ADR-007). Uso: cd tests/frontend && npm ci && npm test
// Sirve los archivos estáticos de la app y simula la API con el contrato de design.md:
// no necesita PHP ni base de datos.
const { defineConfig } = require('@playwright/test');
const path = require('path');

const PUERTO = Number(process.env.PUERTO_FRONT || 8090);
const RAIZ = path.resolve(__dirname, '..', '..');

module.exports = defineConfig({
    testDir: __dirname,
    testMatch: /.*\.spec\.js$/,
    fullyParallel: true,
    forbidOnly: !!process.env.CI,
    retries: 0,
    reporter: process.env.CI ? [['list'], ['github']] : 'list',
    use: {
        baseURL: `http://127.0.0.1:${PUERTO}`,
        browserName: 'chromium',
        // Para usar un Chromium ya instalado (sin descargar): PW_CHROMIUM_PATH=/ruta/a/chrome
        launchOptions: process.env.PW_CHROMIUM_PATH ? { executablePath: process.env.PW_CHROMIUM_PATH } : {},
    },
    webServer: {
        command: `python3 -m http.server ${PUERTO} --bind 127.0.0.1 --directory "${RAIZ}"`,
        url: `http://127.0.0.1:${PUERTO}/index.html`,
        reuseExistingServer: !process.env.CI,
        timeout: 15000,
    },
});
