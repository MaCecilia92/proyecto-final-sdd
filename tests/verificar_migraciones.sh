#!/usr/bin/env bash
# Verifica las migraciones (Skill migracion-sql, D-16). Uso: bash tests/verificar_migraciones.sh
# 1) crea una base con el esquema de la entrega 1 y le carga datos
# 2) aplica todas las migraciones DOS veces (tienen que ser idempotentes)
# 3) compara el resultado con una instalación nueva desde sql/schema.sql
# 4) comprueba que los datos viejos sigan ahí
set -euo pipefail

cd "$(dirname "$0")/.."
H="${DB_HOST:-127.0.0.1}"; P="${DB_PORT:-3306}"; U="${DB_USER:-root}"; PW="${DB_PASS:-}"
sql() { MYSQL_PWD="$PW" mysql -h "$H" -P "$P" -u "$U" -N "$@"; }

MIG=app_comentarios_mig_test
NUE=app_comentarios_nuevo_test
for b in "$MIG" "$NUE"; do
  sql -e "DROP DATABASE IF EXISTS $b; CREATE DATABASE $b CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
done

sql "$MIG" < tests/fixtures/schema_entrega1.sql
sql "$MIG" -e "INSERT INTO comentario (autor, contenido) VALUES ('Ana', 'Comentario viejo');
               INSERT INTO respuesta (comentario_id, autor, contenido) VALUES (LAST_INSERT_ID(), 'Leo', 'Respuesta vieja');"

for vuelta in 1 2; do
  for m in sql/migraciones/*.sql; do
    sql "$MIG" < "$m"
  done
done
echo "  ok    migraciones aplicadas dos veces sin error"

sql "$NUE" < sql/schema.sql
estructura() {
  sql -e "SELECT TABLE_NAME, COLUMN_NAME, COLUMN_TYPE, IS_NULLABLE FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = '$1' ORDER BY TABLE_NAME, COLUMN_NAME;
          SELECT TABLE_NAME, CONSTRAINT_NAME, CONSTRAINT_TYPE FROM information_schema.TABLE_CONSTRAINTS
            WHERE CONSTRAINT_SCHEMA = '$1' ORDER BY TABLE_NAME, CONSTRAINT_NAME;
          SELECT DISTINCT TABLE_NAME, INDEX_NAME FROM information_schema.STATISTICS
            WHERE TABLE_SCHEMA = '$1' ORDER BY TABLE_NAME, INDEX_NAME;"
}
if ! diff <(estructura "$MIG") <(estructura "$NUE"); then
  echo "FALLA: la base migrada no quedó igual a sql/schema.sql"; exit 1
fi
echo "  ok    base migrada == instalación nueva desde sql/schema.sql"

viejas=$(sql "$MIG" -e "SELECT COUNT(*) FROM respuesta WHERE contenido = 'Respuesta vieja' AND respuesta_padre_id IS NULL;")
if [ "$viejas" != "1" ]; then
  echo "FALLA: la respuesta existente no quedó como nivel 1"; exit 1
fi
echo "  ok    los datos existentes quedaron como nivel 1"

sql -e "DROP DATABASE $MIG; DROP DATABASE $NUE;"
echo "PASA"
