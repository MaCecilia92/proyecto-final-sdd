# ADR-006 · «Vacío» se define por caracteres visibles Unicode

- **Estado:** Aceptada · 2026-12-14
- **Origen:** spec 002 (RN-VAL-001 a RN-VAL-003) · Decisiones D-18, D-19, D-20, D-23
- **Modifica:** la noción de vacío de RN-003 y D-06 (spec 001)

## Contexto
La spec 001 rechazaba textos vacíos con `trim()` + comparación con `''`. `trim()` solo conoce seis
caracteres ASCII. Al probar la API, se guardaron comentarios hechos de espacios duros, espacios de
ancho cero, BOM, espacio ideográfico, tildes sueltas y caracteres de control: todos se ven como una
tarjeta **en blanco**.

## Alternativas
1. **Definir «vacío» en positivo: no tiene ningún carácter de las categorías L, N, P o S de Unicode.**
2. Lista negra: agregar a `trim()` los invisibles conocidos. Siempre falta alguno (hay decenas en
   `\p{Cf}` y `\p{Z}`), y la lista hay que mantenerla.
3. Exigir al menos una letra o un número: rechaza respuestas legítimas como «👍» o «!!!».
4. Validar en la base con `REGEXP`: MySQL 8 (ICU) y MariaDB (PCRE) no tratan igual `\p{…}`, y en
   XAMPP corre cualquiera de los dos.

## Decisión
Opción 1, implementada en `api/validacion.php` con expresiones regulares Unicode de PCRE (flag `/u`),
que vienen incluidas en PHP sin extensiones extra.
- **Recorte** (D-19): se quitan en los extremos `\s`, `\p{Z}` y `\p{Cf}`.
- **Visible** (D-18): al menos un `[\p{L}\p{N}\p{P}\p{S}]`.
- **Control** (D-20): `\p{Cc}` excepto `\n`, `\r`, `\t` → se rechaza, no se borra.
- La interfaz aplica la misma regla con `/[\p{L}\p{N}\p{P}\p{S}]/u` de JavaScript (D-22).

## Consecuencias
- (+) Se cierra la clase de error, no un caso: un invisible nuevo de Unicode ya queda cubierto.
- (+) Como la validación estaba centralizada (D-05), el arreglo alcanza a comentarios, respuestas y
  respuestas de nivel 2 sin tocar otros módulos.
- (−) Una marca combinante sola (U+0301) cuenta como invisible; una «á» descompuesta (a + U+0301)
  es visible por la «a». Es el comportamiento esperado.
- (−) La base no repite esta regla (D-23). Un `INSERT` directo con un espacio duro pasaría el `CHECK`
  de D-09. Lo compensan el único punto de entrada (D-04) y los tests del gate.
