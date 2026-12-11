# Tests de Taller Moreno

## Cómo ejecutarlos

Requisito: Docker. Desde la raíz del repositorio:

```bash
docker compose -f tests/compose.test.yaml run --rm phpunit
docker compose -f tests/compose.test.yaml down
```

El primer comando construye el entorno (PHP 8.3, como en producción, con mysqli y PCOV), arranca una MySQL 8.0 de pruebas en memoria, instala PHPUnit con Composer y ejecuta las dos suites con el informe de cobertura. El segundo borra la BD de pruebas.

Para ejecutar solo una suite: `... run --rm phpunit sh -c "vendor/bin/phpunit --testsuite unitarios"` (o `integracion`).

## Qué hay

| Suite | Fichero | Tests | Contra qué |
|---|---|---|---|
| `unitarios` | `tests/Unit/TarifasTest.php` | 19 | Funciones puras de `tarifas.php`, sin BD ni red |
| `integracion` | `tests/Integration/BaseDatosTest.php` | 9 | MySQL 8.0 real, creada con los **mismos scripts que producción** (`setup.sql` + `deploy/db/init/02-usuario.sh`), con el **usuario de la aplicación** (no root) |

- Patrón **AAA** (Arrange / Act / Assert).
- Integración: cada test se ejecuta dentro de una transacción que se deshace en `tearDown`, así que los tests son independientes y no dejan datos cambiados. La BD vive en `tmpfs`: cada ejecución empieza limpia.
- La contraseña de `tests/docker/db_app_password.test` es **solo para la BD desechable de pruebas**. No tiene relación con la de producción, que se genera aleatoria en el servidor y nunca se versiona.

## Qué cubren

| Área | Qué se comprueba |
|---|---|
| Tarifas | Tarifa base de los 4 tipos; tipo desconocido = 0; distinción de mayúsculas; mano de obra a 28 EUR/h proporcional; minutos negativos, en texto y no numéricos; descuento del 10 % desde 3 años (y no con 2, ni acumulativo); redondeo a 2 decimales; coherencia con los precios del panel (118 / 73 / 63 EUR) |
| Datos | La BD se crea con los datos de ejemplo; la consulta del panel (JOIN citas–clientes, ORDER BY fecha) devuelve lo esperado; todos los tipos de la BD tienen tarifa; el cambio de estado (UPDATE) funciona |
| **Mínimo privilegio (req. 5)** | El usuario de la app **no** puede DELETE, INSERT, DROP, leer `mysql.user` ni leer ficheros del servidor (`LOAD_FILE`) |

**Cobertura de líneas de `tarifas.php`: 100 % (11/11).**

**Comprobación de que los tests detectan errores:** al cambiar a propósito la tarifa por hora (28 → 30) y el umbral del descuento (3 → 2 años) en `tarifas.php`, fallan 10 de los 19 tests unitarios. Al restaurar el fichero, vuelven a pasar los 19.

## Qué NO cubren (y por qué)

| No cubierto | Motivo |
|---|---|
| `login.php`, `panel.php`, `subir.php`, `presupuesto.php`, `salir.php` | Mezclan lógica, SQL y HTML, y llaman a `header()`/`exit`: no se pueden cargar en un test sin ejecutar la página. Para probarlos hay que extraer la lógica a funciones (se hace en la corrección de vulnerabilidades, con sus tests) |
| Autenticación (consulta del login con MD5) | Está incrustada en `login.php`. El fallo de inyección SQL se demuestra en la auditoría (`informe.md`) con explotación real |
| Comportamiento HTTP (cabeceras, redirecciones, mTLS, métodos, 403/405) | No es código PHP: se verifica con pruebas de sistema (`curl`, `Test-NetConnection`) contra el despliegue, documentadas en el PDF |
| Rendimiento y concurrencia | Fuera del alcance |
| Subida de ficheros y descarga de presupuestos | Dependen de `$_FILES`/rutas en scripts de página; se cubren en la auditoría y, tras la corrección, con tests de las funciones de validación |

## Comportamientos dudosos detectados por los tests (para el informe)

- **Tipo desconocido**: `calcular_precio('chapa', 60)` devuelve 28 EUR (solo mano de obra), sin error. Una cita con un tipo mal escrito (`'Frenos'` en vez de `'frenos'`) saldría más barata en silencio. No se cambia: es una regla de negocio que debe confirmar el taller.
