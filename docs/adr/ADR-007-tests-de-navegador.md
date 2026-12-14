# ADR-007 · Tests de navegador del front con Playwright y una API simulada

- **Estado:** Aceptada · 2026-12-14
- **Origen:** RF-ANI-007 (CA-ANI-11), RF-VAL-006 (CA-VAL-14), RF-CON-002 (CA-CON-02) ·
  separación front/back en el gate y en los agentes (`docs/plan-orquestacion.md`)
- **Excepción a:** «sin npm» de `AGENTS.md` y del diseño 001 §1, **solo** dentro de `tests/frontend/`

## Contexto
Tres criterios se cumplen únicamente en el navegador: que el nivel 2 no muestre «Responder», que la
interfaz avise sin enviar el pedido y que el HTML se vea como texto. El evaluador de PHP (ADR-004)
no ejecuta JavaScript, así que hasta ahora se probaban **a mano** y quedaban anotados en el
registro. Si alguien los rompía, el gate seguía en verde. Además, al separar el trabajo en un agente
de front y uno de back, cada uno necesita su propio control en el gate.

## Alternativas
1. **Playwright (`@playwright/test`) en `tests/frontend/`, con la API simulada según el contrato y
   los archivos estáticos servidos con `python3 -m http.server`.**
2. Playwright contra la app real (PHP + MySQL): prueba lo mismo que el evaluador, es más lento y
   ata el job del front a la base.
3. Tests de JS sin navegador (jsdom): no aplica la CSP ni el comportamiento real del DOM.
4. Seguir con pruebas manuales: no frenan una regresión.

## Decisión
Opción 1.
- **npm existe solo en `tests/frontend/`**, con la versión fijada en `package.json` y
  `package-lock.json`. La app no carga nada de ahí: sigue sin npm, sin build y sin CDN.
- **La API se simula con la forma exacta del contrato** (`tests/frontend/api-simulada.js`). Así el
  job `frontend` no necesita PHP ni base, y prueba que la interfaz respeta el contrato. Que el
  backend lo respete lo prueba el evaluador (job `backend`).
- Cada test lleva el ID del criterio (`CA-…`), y la auditoría lo cuenta igual que a los de PHP.

## Consecuencias
- (+) CA-ANI-11, CA-VAL-14 y CA-CON-02 (en su parte de interfaz) quedan en el gate.
- (+) El job del front corre en segundos y es independiente del back, como pide el plan de
  orquestación por capa.
- (−) Si el contrato cambia, hay que actualizar `api-simulada.js` en el mismo PR. Si no se hace, el
  front puede pasar contra un contrato viejo. Lo frena la regla del plan de orquestación: el contrato
  no lo cambia un agente solo.
- (−) Suma una dependencia de desarrollo (`@playwright/test`) y la descarga de Chromium en CI.
