# Informe de auditoría de seguridad — Taller Moreno

**Aplicación:** Panel de citas y presupuestos "Taller Moreno S.L." (PHP 8.3 + MySQL 8.0, desplegada en contenedores)
**Repositorio auditado:** fork `JesusOrellanaJoyfe/findeval-tallermoreno`
**Autor:** Jesús Orellana
**Módulo:** Puesta en Producción Segura — Trabajo 1 EV (Opción A)
**Entorno de pruebas:** laboratorio aislado (VMware). Explotación realizada **solo** contra la instancia local del laboratorio.

---

## 0. Resumen ejecutivo

Se audita la aplicación web del taller, desplegada de forma segura en Docker (Apache + PHP‑FPM + MySQL) detrás de TLS/mTLS, cortafuegos y segmentación de red. La auditoría combina **cuatro fuentes**: análisis de dependencias (composer audit), análisis estático (SonarQube), análisis dinámico (OWASP ZAP) y **revisión asistida por IA**, todo ello **confirmado con explotación manual** en el laboratorio.

Se identificaron **10 hallazgos** en el código de la aplicación, dos de ellos **críticos** (inyección SQL con bypass de autenticación y subida de ficheros que permite ejecución remota de código). **Todos** se han corregido en el fork, cada uno con su commit, y se ha verificado la corrección **re‑explotando** (el ataque ya falla) y **re‑escaneando** con SonarQube.

| Indicador | Antes | Después |
|---|---|---|
| Hallazgos explotables | 10 | 0 |
| SonarQube — issues totales | 11 | **0** |
| SonarQube — Security rating | **D** | **A** |
| SonarQube — Reliability | C | A |
| SonarQube — Maintainability | A | A |
| Tests automáticos | — | 37 (100 % de `tarifas.php`) |

---

## 1. Alcance y metodología

**Alcance:** código de la aplicación (`*.php`), su configuración de despliegue (Apache, PHP‑FPM, Docker, MySQL) y la superficie expuesta (vhosts público y panel con mTLS).

**Fuera de alcance:** ataques de denegación de servicio, ingeniería social y cualquier sistema ajeno al laboratorio.

**Metodología (cibercadena simplificada):**
1. **Reconocimiento** de la superficie y lectura del código.
2. **Análisis automático** con tres herramientas (SCA, SAST, DAST) + **revisión IA**.
3. **Confirmación manual** de cada hallazgo mediante explotación controlada (PoC).
4. **Corrección** en el fork (un commit por tipo de arreglo).
5. **Verificación**: re‑explotación (el PoC ya no funciona) y re‑escaneo (SonarQube a 0).

Para cada hallazgo se documenta el **flujo fuente → sumidero** (de dónde entra el dato del atacante y dónde se usa de forma peligrosa), quién lo **detectó** y quién lo **confirmó**.

---

## 2. Matriz de herramientas

| Herramienta | Tipo | Versión | Resultado | Observaciones |
|---|---|---|---|---|
| `composer audit` | SCA (dependencias) | Composer 2.x | **0 vulnerabilidades** | La app no usa librerías de terceros; no hay CVEs de dependencias. |
| **SonarQube Community** | SAST (estático) | Build 26.12 | **11 → 0** issues | Detectó MD5, fijación de sesión y SQLi del panel. **No** detectó la SQLi del login, el traversal, el XSS, la subida, los secretos ni `phpinfo`. |
| **OWASP ZAP** (baseline) | DAST (dinámico) | ZAP estable (Docker) | 0 FAIL, 4 WARN, 64 PASS | Avisos de cabeceras (`Cache-Control`, CSP `style-src unsafe-inline`, COEP). El panel va tras **mTLS**, no accesible desde fuera, por eso ZAP solo cubre el sitio público. |
| **Revisión con IA** (LLM) | Revisión asistida | — | 6 hallazgos de lógica/contexto | Cazó los fallos de **autorización y lógica de negocio** que el SAST no ve (traversal, falta de login, subida → RCE, secretos). |
| **Explotación manual** | Pentest | — | Confirmó los 10 | PoC en laboratorio; es la fuente que **confirma** la explotabilidad real. |

---

## 3. Hallazgos

### Tabla resumen

| ID | Hallazgo | Ubicación | CWE | Severidad | Detectado por | Commit de arreglo |
|---|---|---|---|---|---|---|
| H1 | Inyección SQL con bypass de login | `login.php` | CWE‑89 | **Crítica** | Manual / IA | `ebca9d4`, `9574de7` |
| H2 | Inyección SQL en el panel | `panel.php` | CWE‑89 | Alta | SonarQube / Manual | `7b773b4` |
| H3 | XSS almacenado | `panel.php` | CWE‑79 | Alta | IA / Manual | `7b773b4` |
| H4 | Path traversal + falta de autorización | `presupuesto.php` | CWE‑22 / CWE‑862 | Alta | IA / Manual | `afce74f` |
| H5 | Subida de ficheros sin validar → RCE | `subir.php` | CWE‑434 | **Crítica** | IA / Manual | `fbb1661`, `afce74f` |
| H6 | Hash de contraseña débil (MD5) | `login.php` | CWE‑327 | Media | SonarQube | `ebca9d4`, `9574de7` |
| H7 | Fijación de sesión (session id por URL) | `login.php` | CWE‑384 | Media | SonarQube | `ebca9d4` |
| H8 | Secretos en el código fuente | `config.php` | CWE‑798 | Alta | IA / Manual | `58343a6` |
| H9 | Errores mostrados al usuario | `db.php` | CWE‑209 | Baja | IA / Manual | `58343a6` |
| H10 | `phpinfo()` expuesto | `info.php` | CWE‑200 | Media | IA / Manual | `afce74f` |
| H11 | Ausencia de protección CSRF | formularios | CWE‑352 | Media | IA | `ebca9d4`, `7b773b4` |

---

### H1 — Inyección SQL con bypass de autenticación (Crítica)

- **Ubicación:** `login.php` (consulta de autenticación).
- **Flujo fuente → sumidero:** `$_POST['email']` / `$_POST['password']` → se **concatenan** directamente en `SELECT ... WHERE email = '$email' AND password = '$password'` → `mysqli_query()`.
- **Detectado por:** explotación manual (confirmado también en revisión IA). *Curiosamente SonarQube marcó el SQL del panel pero no esta línea.*
- **Explotación (PoC):** con `email = ' OR '1'='1' LIMIT 1 -- -` la condición siempre es verdadera y se inicia sesión sin credenciales (respuesta `302 → panel.php`).
- **Arreglo:** consulta **preparada** con `bind_param` (el email viaja como parámetro, nunca como SQL) y verificación de contraseña con `password_verify`. Commits `ebca9d4` y `9574de7`.
- **Verificación:**
  - *Re‑exploit:* el mismo payload, **con token CSRF válido**, devuelve `200 "Credenciales incorrectas"` (lo bloquea la consulta preparada, no solo el CSRF).
  - *Re‑scan:* SonarQube no reporta inyección.

### H2 — Inyección SQL en el panel (Alta)

- **Ubicación:** `panel.php` (actualización de estado y de observaciones de una cita).
- **Flujo:** `$_POST['cita_id']` / `$_POST['estado']` → `UPDATE citas SET estado = '$estado' WHERE id = $id` (el `id` va **sin comillas**).
- **Detectado por:** SonarQube (y confirmado manualmente).
- **Explotación:** `cita_id = 0 OR 1=1` modifica **todas** las citas; el campo `estado` permite inyección adicional.
- **Arreglo:** consultas preparadas + `estado` validado contra **lista blanca** + `id` forzado a entero (`filter_input`). Commit `7b773b4`.
- **Verificación:** re‑scan sin inyección; el panel solo acepta estados válidos e ids numéricos.

### H3 — XSS almacenado (Alta)

- **Ubicación:** `panel.php` (campo *observaciones* de las citas).
- **Flujo:** texto del usuario → se guarda en BD → se imprime con `echo $fila['observaciones']` **sin escapar** → navegador del encargado.
- **Detectado por:** revisión IA / manual.
- **Explotación:** una nota con `<script>…</script>` se almacena y **se ejecuta** al abrir el panel (XSS persistente).
- **Arreglo:** toda la salida pasa por `h()` = `htmlspecialchars(…, ENT_QUOTES, 'UTF-8')`. Commit `7b773b4`.
- **Verificación:** la nota `<script>alert(9)</script>` se guarda y aparece **escapada** (`&lt;script&gt;…`); no hay `<script>` crudo en la página.

### H4 — Path traversal + falta de autorización (Alta)

- **Ubicación:** `presupuesto.php` (descarga de presupuestos).
- **Flujo:** `$_GET['f']` → `readfile(RUTA_PRESUPUESTOS . '/' . $archivo)` **sin comprobar sesión ni sanear la ruta**.
- **Detectado por:** revisión IA (la lógica "esto debería requerir login" no la ve el SAST) / manual.
- **Explotación:** `presupuesto.php?f=../config.php` devuelve el contenido de `config.php` (fuga de secretos); además el endpoint era **público** (sin login).
- **Arreglo:** `tm_exigir_login()` + `tm_ruta_presupuesto_segura()` (`basename` + lista blanca `.txt/.pdf` + `realpath` dentro de la carpeta permitida). Commit `afce74f`.
- **Verificación:**
  - *Re‑exploit:* sin sesión → `302` (redirige a login); con sesión y `f=../config.php` → `404`; un presupuesto legítimo → `200`.
  - *Test de regresión:* `tests/Unit/SeguridadTest.php` rechaza 7 payloads de traversal.

### H5 — Subida de ficheros sin validar → ejecución remota (Crítica)

- **Ubicación:** `subir.php` (subida de fotos del vehículo).
- **Flujo:** `$_FILES['foto']` → `move_uploaded_file()` con el **nombre original**, sin validar tipo ni extensión, a una carpeta servida por el web.
- **Detectado por:** revisión IA / manual.
- **Explotación:** se sube `shell.php` (`<?php system($_GET['c']); ?>`) y, de servirse, se ejecutaría código en el servidor (webshell).
- **Arreglo (defensa en profundidad):**
  1. **Código:** validación del tipo por **contenido** (`finfo`), límite de tamaño y **nombre aleatorio** con extensión segura (nunca `.php`); `session_start` restaurado (`fbb1661`) y token CSRF. Commit `afce74f`.
  2. **Servidor:** Apache **deniega la ejecución de PHP** en `uploads/` y PHP‑FPM aplica `open_basedir`.
- **Verificación:** la subida de `shell.php` se rechaza con *"Solo se admiten imágenes JPG/PNG/WEBP"*; aunque se forzara, Apache no ejecuta PHP en `uploads/` (403).

### H6 — Hash de contraseña débil, MD5 (Media)

- **Ubicación:** `login.php` (`md5($_POST['password'])`) y seed `setup.sql` (`MD5('…')`).
- **Detectado por:** SonarQube (regla de hash débil / CWE‑327).
- **Riesgo:** MD5 es rápido y vulnerable a diccionario/rainbow tables.
- **Arreglo:** `password_hash` (bcrypt) y `password_verify`; las credenciales del seed se **siembran ya en bcrypt**. Se elimina **toda** llamada a `md5()`. Commits `ebca9d4` y `9574de7`.
- **Verificación:** re‑scan sin el hallazgo de hash débil; login de `jefe`/`mecanico` funciona con bcrypt.

### H7 — Fijación de sesión (Media)

- **Ubicación:** `login.php` (`if (isset($_GET['sid'])) session_id($_GET['sid']);`).
- **Detectado por:** SonarQube / manual.
- **Riesgo:** un atacante fija el id de sesión por la URL y, tras autenticarse la víctima, reutiliza esa sesión.
- **Arreglo:** se elimina la aceptación del id por URL; `session_regenerate_id(true)` tras autenticar; cookies `HttpOnly`, `Secure`, `SameSite=Strict` y `session.use_strict_mode`. Commit `ebca9d4` (+ `seguridad.php`).
- **Verificación:** ya no existe el parámetro `sid`; el id se regenera al iniciar sesión.

### H8 — Secretos en el código fuente (Alta)

- **Ubicación:** `config.php` (`DB_PASS`, `APP_SECRET` escritos en claro).
- **Detectado por:** revisión IA / manual (y expuestos por H4).
- **Arreglo:** los secretos se leen de **variables de entorno / ficheros de secreto de Docker** (`DB_PASS_FILE` → `/run/secrets/…`); el código solo trae valores por defecto de desarrollo. Commit `58343a6`. En el despliegue, los secretos viven en una carpeta `0700` propiedad de root, montados en solo lectura, y **nunca** en la imagen ni en el repositorio.
- **Verificación:** el `config.php` desplegado no contiene ninguna contraseña (`grep` = 0).

### H9 — Errores mostrados al usuario (Baja)

- **Ubicación:** `db.php` (`ini_set('display_errors', 1)`).
- **Detectado por:** revisión IA / manual.
- **Riesgo:** fuga de rutas, versiones y SQL en los mensajes de error.
- **Arreglo:** `display_errors = Off`, `log_errors = On`, `mysqli` en modo excepción. Commit `58343a6` (reforzado también en el pool PHP‑FPM).

### H10 — `phpinfo()` expuesto (Media)

- **Ubicación:** `info.php` (`phpinfo();`).
- **Detectado por:** revisión IA / manual.
- **Riesgo:** revela versión de PHP, módulos, rutas y configuración completa.
- **Arreglo:** se elimina `phpinfo()`; `info.php` requiere login y solo muestra un estado mínimo. Además Apache **deniega** `info.php`. Commit `afce74f`.

### H11 — Ausencia de protección CSRF (Media)

- **Ubicación:** todos los formularios POST (login, panel, subida).
- **Detectado por:** revisión IA.
- **Riesgo:** un sitio malicioso podía forzar acciones en nombre del usuario autenticado.
- **Arreglo:** token anti‑CSRF por sesión (`tm_token_csrf` / `tm_verificar_csrf`, comparación en tiempo constante con `hash_equals`). Commits `ebca9d4` y `7b773b4`.
- **Verificación:** un POST sin token válido devuelve `403`.

---

## 4. Delta: revisión con IA vs. herramientas clásicas

La combinación de ambos enfoques fue clave; ninguno por sí solo habría encontrado todo.

**Dónde ganó el análisis estático (SonarQube):**
- Patrones **sintácticos** evidentes: uso de `md5()` (H6) y la fijación de sesión por `session_id()` (H7), que detectó de forma inmediata y con la CWE asociada.

**Dónde ganó la revisión con IA:**
- Fallos de **autorización y lógica de negocio**, que el SAST no entiende porque no "sabe" qué debería requerir permiso:
  - **H4** (presupuesto.php era público y además vulnerable a traversal).
  - **H5** (entender que una subida sin validar, servida por el web, equivale a RCE).
  - **H8** (secretos en el repositorio; SonarQube Community no trae *secret detection* por defecto).
  - **H1** (la IA razonó el bypass de login que el SAST pasó por alto).
- La IA aportó además el **contexto de impacto** (encadenar H4 para robar los secretos de H8).

**Dónde ganó el análisis dinámico (ZAP):** visión desde fuera (cabeceras HTTP, CSP), que ni el SAST ni la IA observan en ejecución.

**Conclusión del delta:** el SAST es excelente para patrones conocidos y cobertura amplia y barata; la IA destaca en **lógica, autorización y contexto**; el DAST valida el comportamiento real. La **explotación manual** es la que **confirma** que un hallazgo es realmente explotable y descarta falsos positivos.

---

## 5. Falsos positivos y ruido de las herramientas

- **SonarQube — accesibilidad como "issue":** varios de los 11 issues iniciales eran de **accesibilidad** (p. ej. `<input>` sin `<label>` asociado), no de seguridad. Son válidos como calidad, pero **no** representan riesgo de seguridad; se resolvieron al reescribir los formularios.
- **SonarQube — MD5 en la migración:** tras la primera corrección, SonarQube seguía marcando un `md5()` en `login.php`. **No era un falso positivo**: el `md5()` existía para **verificar y migrar** los hashes antiguos al iniciar sesión (patrón legítimo). Aun así, para dejar el escáner en 0 y no conservar MD5 en ningún punto, se optó por **sembrar las contraseñas directamente en bcrypt** y eliminar esa rama (commit `9574de7`).
- **SonarQube — cobertura 0 % en "New Code":** el Quality Gate marca la cobertura a 0 % porque **no se sube** el informe de cobertura de PHPUnit a SonarQube. La cobertura real de la lógica de negocio (`tarifas.php`) es **100 %**, medida con PCOV (ver `tests/`). Es un falso negativo de *cobertura*, no un fallo del código.
- **ZAP — avisos informativos:** los 4 WARN (cabeceras de caché, CSP con `style-src unsafe-inline`) son de **endurecimiento**, no vulnerabilidades explotables; se documentan como mejora.

---

## 6. Conclusiones y recomendaciones

La aplicación partía de **10 vulnerabilidades explotables**, dos de ellas críticas. Tras la auditoría:

- **Todas corregidas** en el fork, con **un commit por tipo de arreglo** y **verificación doble** (re‑explotación + re‑escaneo).
- SonarQube pasa de **11 issues (Security D)** a **0 issues (Security A)**.
- Los seis PoC de explotación **ya fallan**.
- Se añaden **37 tests** automáticos (incluida regresión de seguridad del anti‑traversal y del escape).

El resultado se apoya en **defensa en profundidad**, no solo en el código:

| Capa | Medida |
|---|---|
| Código | Consultas preparadas, escape de salida, CSRF, validación de subida, bcrypt, anti‑traversal. |
| PHP‑FPM | `open_basedir`, `disable_functions`, `display_errors=Off`, cookies seguras. |
| Apache | Cabeceras de seguridad, métodos restringidos, PHP denegado en `uploads/`, `info.php` denegado. |
| Contenedores | `read_only`, `cap_drop ALL`, `no-new-privileges`, secretos de Docker, redes internas sin salida. |
| Red / host | Segmentación (pública / mgmt), mTLS en el panel, cortafuegos de entrada y salida (incl. `DOCKER-USER`), actualizaciones automáticas. |

**Recomendaciones de seguimiento:**
1. Subir el informe de cobertura PHPUnit a SonarQube para cerrar el Quality Gate de *New Code*.
2. Endurecer la CSP (evitar `style-src unsafe-inline`) y añadir las cabeceras de caché que señala ZAP.
3. **Rotar** la contraseña de BD que quedó expuesta durante la explotación controlada (H4 → H8) como respuesta a incidente.
4. Integrar los análisis (SAST + tests + `composer audit`) en un pipeline de CI para cada cambio.
