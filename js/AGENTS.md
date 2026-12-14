# js/AGENTS.md · Reglas de la capa de interfaz (front)

Complementa al `AGENTS.md` de la raíz. Vale para `js/`, `css/` e `index.html`. Es el contexto del
agente **frontend** ([`.claude/agents/frontend.md`](../.claude/agents/frontend.md)).

## Seguridad
- El texto de usuario se asigna **solo** con `textContent`. Prohibido asignarlo a `innerHTML` u
  `outerHTML`, y usar `insertAdjacentHTML` o `document.write`. La auditoría lo bloquea en el gate.
  *(origen: ADR-002, RN-006)*
- `index.html` tiene CSP `script-src 'self'; style-src 'self'`: nada de `<script>` ni `style=` en
  línea, nada de `eval`, ni de `new Function` o `setTimeout` con texto. *(origen: ADR-002)*

## Stack
- JavaScript vanilla en **un solo archivo**, `js/conversacion.js`; CSS nativo con variables en
  `css/style.css`. Sin librerías, sin CDN, sin build. *(origen: design.md 001 §1)*
- npm existe **solo** en `tests/frontend/` y nunca lo carga la app. *(origen: ADR-007)*

## Contrato con el backend
- La interfaz consume la API tal como la definen `specs/001-conversacion/design.md` §4 y
  `specs/003-respuestas-anidadas/design.md` §3. No asumas campos que no estén ahí. Si hace falta
  uno, se pide con un cambio de spec, no se inventa. *(origen: plan-orquestacion.md, contrato)*
- Los mensajes de error que se muestran son los que manda el servidor (`error.mensaje`); el campo
  a marcar es `error.campo`. *(origen: design.md 001 §4)*

## Validación espejo
- `validarTexto()` aplica **la misma regla** que `api/validacion.php`: recorte Unicode, al menos un
  carácter visible, sin caracteres de control y el largo en caracteres. Si cambia una, cambia la
  otra **en el mismo PR**. El servidor sigue siendo la autoridad. *(origen: D-22, ADR-006)*
- Si la validación falla, **no se envía el pedido**. *(origen: RF-VAL-006, CA-VAL-14)*

## Interfaz
- Solo las respuestas de nivel 1 muestran «Responder»; el nivel 2 no. *(origen: RF-ANI-007, CA-ANI-11)*
- Cada campo tiene su `<label>` asociado, el error marca `aria-invalid` y el aviso va en una región
  `aria-live`. *(origen: index.html, accesibilidad)*

## Verificación
- Los tests de `tests/frontend/` corren contra una **API simulada** con las respuestas del contrato,
  así que el front se prueba sin PHP ni base. No los modifiques para que pasen. *(origen: ADR-004, ADR-007)*
