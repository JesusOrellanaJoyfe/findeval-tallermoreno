#!/bin/bash
# Usuario de la aplicación con privilegios mínimos (req. 5)
# Solo puede conectarse desde la red interna "datos" (172.30.30.0/24) y solo SELECT y UPDATE.
#
# La imagen mysql CARGA (source) los .sh sin permiso de ejecución y EJECUTA los que lo tienen
# (p. ej. al montarlos desde Windows). docker_process_sql solo existe al cargarlo, así que
# si no está se usa el cliente mysql por el socket local con la contraseña de root en MYSQL_PWD
# (variable de entorno: no aparece en la línea de comandos ni en "ps").
if declare -F docker_process_sql > /dev/null; then
    ejecutar_sql() { docker_process_sql; }
else
    ejecutar_sql() { MYSQL_PWD="${MYSQL_ROOT_PASSWORD}" mysql --protocol=socket -uroot; }
fi

APP_PASS="$(cat /run/secrets/db_app_password)"
ejecutar_sql <<EOSQL
CREATE USER 'tallermoreno'@'172.30.30.%' IDENTIFIED BY '${APP_PASS}';
GRANT SELECT, UPDATE ON tallermoreno.* TO 'tallermoreno'@'172.30.30.%';
EOSQL
unset APP_PASS
