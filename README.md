# 💬 App de Comentarios · Proyecto final SDD

Proyecto final del trayecto **Arquitectos de Orquestación e Ingeniería IA** (Silicon Misiones).
Es la App de Comentarios rehecha **de punta a punta con desarrollo guiado por especificación (SDD)**:
cada línea de código sale de un requisito escrito en EARS, de una decisión registrada y de un test
que se escribió antes.

**Entrega 1:** publicar un comentario y responder a un comentario.
**Entrega 2:** responder a una respuesta (segundo nivel de respuestas).
**Entrega 3:** validación del contenido: no se aceptan textos vacíos, ni los que solo tienen espacios o caracteres invisibles.

```
php tests/auditoria_trazabilidad.php   →  PASA  (3 specs · 46 criterios con test · 23 requisitos trazados)
php tests/run.php                      →  PASA  (44/44)   backend
bash tests/verificar_migraciones.sh    →  PASA            backend
cd tests/frontend && npm test          →  PASA  (9/9)     frontend
```

---

## 🧭 El método, fase por fase

Es el orden en que se encara un pedido nuevo. Entre paréntesis, la semana del curso que lo respalda.

| # | Fase | Artefactos en este repo |
|---|---|---|
| 0 | **Diagnóstico:** por qué falla el vibe coding (S1–S2) | [`docs/00-diagnostico-base.md`](docs/00-diagnostico-base.md): 8 síntomas reales de la versión base |
| 1 | **Especificar el requisito en EARS** (S3) | [001](specs/001-conversacion/requirements.md), [002](specs/002-validacion-contenido/requirements.md) y [003](specs/003-respuestas-anidadas/requirements.md): 23 requisitos, 44 criterios |
| 2 | **Diseñar y registrar la decisión (ADR)** (S4) | [`design.md` 001](specs/001-conversacion/design.md) (D-01…D-11), [`design.md` 003](specs/003-respuestas-anidadas/design.md) (D-12…D-17), [`design.md` 002](specs/002-validacion-contenido/design.md) (D-18…D-23) y [`docs/adr/`](docs/adr/) (ADR-001…006) |
| 3 | **Dar contexto y reglas al agente** (S5, S8) | [`AGENTS.md`](AGENTS.md), reglas por capa en [`api/AGENTS.md`](api/AGENTS.md) y [`js/AGENTS.md`](js/AGENTS.md), agentes [`backend`](.claude/agents/backend.md) y [`frontend`](.claude/agents/frontend.md), skills [`migracion-sql`](.claude/skills/migracion-sql/SKILL.md) y [`feature-sdd`](.claude/skills/feature-sdd/SKILL.md) |
| 4 | **Planificar y ejecutar con datos reales** (S6, S7, S9, S10) | [`plan-conexion-mcp.md`](docs/plan-conexion-mcp.md), [`.mcp.json`](.mcp.json), [`plan-orquestacion.md`](docs/plan-orquestacion.md), [`memoria-hitl.md`](docs/memoria-hitl.md), [`.claude/settings.json`](.claude/settings.json) |
| 5 | **Verificar con gate y auditoría** (S11) | [`gate.yml`](.github/workflows/gate.yml) con tres jobs: `backend` (evaluador y migraciones), `frontend` ([tests de navegador](tests/frontend/), ADR-007) e `integracion` (auditoría) |
| 6 | **Registrar y entregar con trazabilidad** (S12) | `trazabilidad.md` de [001](specs/001-conversacion/trazabilidad.md), [002](specs/002-validacion-contenido/trazabilidad.md) y [003](specs/003-respuestas-anidadas/trazabilidad.md), [`registro-iteraciones.md`](docs/registro-iteraciones.md) |

### Qué técnica resuelve qué problema

| Problema | Técnica | Dónde está |
|---|---|---|
| El agente inventa tablas y columnas que no existen | Servidor MCP sobre datos reales (S7) | `.mcp.json`, `sql/usuario_mcp_lectura.sql` |
| El agente responde distinto cada vez porque no tiene reglas | AGENTS.md + Skills (S8) | `AGENTS.md`, `.claude/skills/` |
| Nadie escribió qué debe hacer el sistema | requirements.md en EARS (S3) | `specs/001-conversacion/requirements.md` |
| Una decisión se pierde al cerrar la sesión | Memoria (Engram) + HITL (S10) | `docs/memoria-hitl.md` |
| Un cambio rompe algo y se publica sin que nadie lo note | Gate + auditoría en CI (S11) | `.github/workflows/gate.yml` |
| El diseño cambió y no quedó el porqué | design.md + ADR (S4) | `docs/adr/` |

### Qué decide qué
- La **spec** manda: si el código, una regla o una memoria la contradicen, gana la spec.
- **AGENTS.md** tiene solo lo que vale para toda tarea; lo puntual va a un **Skill**.
- Lo que no se puede deshacer lo frena un **control técnico** (permisos, usuario de solo lectura),
  no una instrucción.
- El agente no decide si terminó: lo decide un **evaluador** que no puede modificar.

---

## 🚀 Cómo correrlo

**Requisitos:** PHP 8 con `pdo_mysql` y `mbstring`, y MySQL 8 o MariaDB 10.6+ (XAMPP alcanza).

### 1. Base de datos
En phpMyAdmin o en la terminal:
```sql
CREATE DATABASE app_comentarios_sdd CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE app_comentarios_sdd;
-- y después ejecutá el contenido de sql/schema.sql
```
**¿Ya tenías la base de la entrega 1?** No la reinstales: ejecutá
`sql/migraciones/20261214_003_respuestas_anidadas.sql` sobre ella. Agrega el segundo nivel sin tocar
los datos.

Por defecto se conecta como `root` sin contraseña a `127.0.0.1:3306`. Para cambiarlo, mirá
[`.env.example`](.env.example).

### 2. La app
```bash
php -S localhost:8080
```
Abrí <http://localhost:8080>. En XAMPP también funciona copiando la carpeta a `htdocs/`.

### 3. Los tests
```bash
php tests/auditoria_trazabilidad.php   # no necesita base
php tests/run.php                      # crea y BORRA la base app_comentarios_test
bash tests/verificar_migraciones.sh    # necesita el cliente mysql

# Front: no necesita PHP ni base (la API se simula con el contrato)
cd tests/frontend && npm ci && npx playwright install chromium && npm test
```
El evaluador levanta la API con el servidor integrado de PHP y le habla por HTTP, como lo haría
la interfaz. Para cambiar el usuario o la contraseña: `DB_USER=… DB_PASS=… php tests/run.php`.

---

## ⚙️ Stack y estructura

PHP 8 · MySQL 8 · HTML + CSS + JS vanilla. **Sin frameworks, sin bundlers, sin dependencias en la app.**
La única dependencia es de desarrollo: Playwright, para los tests del front (ADR-007).

```
├── AGENTS.md                       reglas para toda tarea + tabla de capas y agentes
├── index.html                      formulario + conversación
├── config.php                      conexión desde variables de entorno
├── api/
│   ├── AGENTS.md                   reglas de la capa de aplicación
│   ├── conversacion.php            único punto de entrada (GET consulta, POST publica)
│   ├── validacion.php              único punto de validación
│   ├── publicacion_comentario.php  F-COM-001
│   ├── publicacion_respuesta.php   F-RES-001
│   ├── consulta_conversacion.php   F-CON-001 (solo lectura)
│   └── acceso_datos.php            único lugar con SQL (consultas preparadas)
├── js/
│   ├── AGENTS.md                   reglas de la capa de interfaz
│   └── conversacion.js             interfaz (textContent, nunca innerHTML)
├── css/style.css
├── sql/
│   ├── schema.sql                  tablas comentario + respuesta (dos niveles)
│   ├── migraciones/                cambios de esquema para bases existentes
│   └── usuario_mcp_lectura.sql     usuario de solo lectura para el MCP
├── specs/001-conversacion/         requirements · design · trazabilidad
├── specs/002-validacion-contenido/ qué es un texto vacío (Unicode)
├── specs/003-respuestas-anidadas/  segundo nivel de respuestas
├── docs/                           diagnóstico, ADR, MCP, orquestación, memoria/HITL, registro
├── tests/                          evaluador, auditoría y migraciones (el agente no los toca)
│   └── frontend/                   tests de navegador con Playwright (único lugar con npm)
├── .claude/                        settings.json (permisos), skills y agents/ (backend, frontend)
├── .mcp.json                       MCP de MySQL (solo lectura) + Engram
└── .github/workflows/gate.yml      gate de CI
```

## 🔌 API

| Pedido | Resultado |
|---|---|
| `GET api/conversacion.php` | `200` con los comentarios y sus respuestas |
| `POST` `{accion: "publicar_comentario", autor, contenido}` | `201 {id}` · `400` |
| `POST` `{accion: "publicar_respuesta", comentario_id, autor, contenido}` | `201 {id}` · `400` · `404` |
| `POST` `{accion: "publicar_respuesta", comentario_id, respuesta_padre_id, autor, contenido}` | nivel 2: `201` · `400 NIVEL_MAXIMO` · `404` |
| Cualquier otro método | `405` |

Detalle completo en [`design.md` §4](specs/001-conversacion/design.md#4-contrato-de-la-api).

## 📚 Base y créditos

Este proyecto parte del material del trayecto **Arquitectos de Orquestación e Ingeniería IA**
(Silicon Misiones), dictado por el **Mgter. Ing. Agustín Encina**.

**Qué se tomó del curso**
- **La app base de la Semana 1** (`api/comments.php`, `js/app.js`, tabla `comments`). Su código
  no se reutilizó: sirvió como punto de partida del diagnóstico
  ([`docs/00-diagnostico-base.md`](docs/00-diagnostico-base.md)).
- **El método SDD y su orden de fases**, tal como los presenta el curso semana a semana (S1–S12) y
  la guía del trabajo final integrador.
- **Las convenciones del repositorio de referencia del curso:** IDs `F-xxx`, `RN-xxx`, `CA` en
  Dado/Cuando/Entonces y `D-xx`; reglas de `AGENTS.md` con su origen; evaluador externo que el
  agente no modifica; tope de iteraciones.
- **La estructura de módulos y varios nombres de archivo** descritos en el README del curso:
  `conversacion.php`, `validacion.php`, `publicacion_comentario.php`, `publicacion_respuesta.php`,
  `consulta_conversacion.php`, `acceso_datos.php`, `plan-conexion-mcp.md`, `memoria-hitl.md`,
  `plan-orquestacion.md`, `usuario_mcp_lectura.sql`, el skill `migracion-sql` y el uso de Engram
  como memoria.

**Qué es propio de este proyecto**
- El contenido de la spec: requisitos EARS, reglas de negocio, 21 criterios de aceptación y dudas
  abiertas.
- Las decisiones D-01…D-11 y los ADR-001…004.
- Todo el código: API PHP, esquema SQL, interfaz y estilos.
- El evaluador de caja negra, la auditoría de trazabilidad y el gate de CI.
- El diagnóstico de la versión base, la prueba de mutación y el registro de iteraciones.

## 🗺️ Próximas entregas

Esta sección es una hoja de ruta: dice qué podría hacerse después y cómo. Todavía no está hecho.

**Cada una sigue el Skill [`feature-sdd`](.claude/skills/feature-sdd/SKILL.md) con su propia carpeta `specs/NNN-…/`**

Cada funcionalidad nueva se trabaja con el mismo método que esta primera entrega. Primero se
escriben los requisitos en EARS, después las decisiones, los tests y recién al final el código. El
Skill `feature-sdd` (en `.claude/skills/`) es la receta paso a paso de ese método. «Su propia
carpeta» significa que cada funcionalidad tiene su spec separada: la actual está en
`specs/001-conversacion/`, la próxima iría en `specs/002-…/`, y así. El número ordena las entregas.

**002 · Validación y control del contenido** · ✅ **Hecha**

Los comentarios vacíos ya se rechazaban desde la entrega 1, pero solo si estaban hechos de espacios
comunes. Al probarlo apareció un hueco: un texto de espacios duros, espacios de ancho cero u otros
caracteres invisibles se guardaba y aparecía como una tarjeta en blanco. La
[spec 002](specs/002-validacion-contenido/requirements.md) define «vacío» como «sin ningún carácter
visible» ([**ADR-006**](docs/adr/ADR-006-texto-visible-unicode.md)) y vale para comentarios,
respuestas de los dos niveles y el nombre del autor. La interfaz avisa antes de enviar.

**003 · Respuestas a respuestas: revisa ADR-001 (DA-01)** · ✅ **Hecha**

Hoy se puede responder a un comentario y también a una respuesta: hay dos niveles. Para llegar ahí
se siguió exactamente lo que decía esta hoja de ruta: la [spec 003](specs/003-respuestas-anidadas/requirements.md)
resolvió la DA-01, y el [**ADR-005**](docs/adr/ADR-005-segundo-nivel-de-respuestas.md) reemplazó la
parte del ADR-001 que fijaba un solo nivel. La base se actualiza con una migración que no toca los
datos existentes. No se puede responder a una respuesta de segundo nivel: si algún día hace falta
un tercero, va en otra spec (DA-ANI-01).

**004 · Autoría y borrado: requiere autenticación (ver ADR-003 y DA-02)**

La app base dejaba que cualquiera borrara cualquier comentario. Se quitó, y el porqué está en el
[**ADR-003**](docs/adr/ADR-003-sin-borrado-sin-autenticacion.md): para que solo el autor pueda
borrar lo suyo, la app tiene que saber quién es cada usuario, y hoy no hay cuentas. El nombre se
escribe a mano, así que cualquiera puede poner «María». La **DA-02** es la «duda abierta 2» del
[`requirements.md`](specs/001-conversacion/requirements.md#6-dudas-abiertas), que deja anotada esa
pregunta sin resolver. La entrega 004 sería agregar usuarios y, recién con eso, el borrado de lo
propio. (Antes figuraba como 002; se corrió para darle ese número a la validación.)

En pocas palabras, cada próxima entrega queda conectada con la decisión que la limita hoy y con la
duda donde se anotó.

---

*Trayecto Arquitectos de Orquestación e Ingeniería IA · Mgter. Ing. Agustín Encina · 2026*
