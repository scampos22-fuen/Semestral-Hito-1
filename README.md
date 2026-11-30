# Semestral-Hito-1

# CafeTrack — Hito #3: Sistema conectado a MySQL de forma segura

**CafeTrack** gestiona los pedidos de la cafetería universitaria. En el Hito #3 todos los datos están en **MariaDB/MySQL**, y la aplicación se conecta con **PDO** usando el usuario de mínimo privilegio `cafetrack_app`. Además:

* todas las consultas son sentencias preparadas;
* los roles se verifican en el servidor en cada petición;
* las acciones quedan registradas en una tabla de auditoría;
* hay procedimientos almacenados con transacción y paginación con `LIMIT`/`OFFSET`;
* la cola de cocina ordena primero los pedidos **urgentes** (cambio de requerimiento de la semana 15).

**Equipo:** Eric Alveo (`eric/desarrollo`) · Francisco Quiñones (`fransisco/Diseno`) · Sergio Ceballos (`sergio/repo`) · Omar Mojica (`omar/Calidad`)

## Requisitos

* XAMPP 8.2 o superior: Apache, PHP 8 con la extensión `pdo_mysql` y MariaDB 10.4+ (o MySQL 8).
* Git, para clonar el repositorio.

## Manual de instalación

1. **Encender** Apache y MySQL desde el panel de control de XAMPP.
2. **Clonar** el proyecto dentro de `htdocs`:
   ```bash
   cd C:\xampp\htdocs
   git clone https://github.com/scampos22-fuen/Semestral-Hito-1.git
   ```
3. **Elegir la contraseña del usuario de la aplicación.** En `Proyecto_Semestral/sql/usuario.sql`, cambiar `CLAVE_FICTICIA_CAMBIAR` por una contraseña propia, sin subir ese cambio a GitHub.
4. **Crear la base de datos.** Abrir CMD en `C:\xampp\mysql\bin` y ejecutar en este orden:
   ```bat
   mysql -u root -p --default-character-set=utf8mb4 < C:\xampp\htdocs\Semestral-Hito-1\Proyecto_Semestral\sql\schema.sql
   mysql -u root -p --default-character-set=utf8mb4 cafetrack_db < C:\xampp\htdocs\Semestral-Hito-1\Proyecto_Semestral\sql\seed.sql
   mysql -u root -p --default-character-set=utf8mb4 cafetrack_db < C:\xampp\htdocs\Semestral-Hito-1\Proyecto_Semestral\sql\procedimientos.sql
   mysql -u root -p < C:\xampp\htdocs\Semestral-Hito-1\Proyecto_Semestral\sql\usuario.sql
   ```
   En una instalación limpia de XAMPP, `root` no tiene contraseña: basta con pulsar Enter cuando la pida. En PowerShell, `<` no funciona; use `cmd /c "mysql ... < archivo.sql"`.
5. **Configurar la conexión.** Copiar `Proyecto_Semestral/config/config.example.php` como `Proyecto_Semestral/config/config.php` y escribir en `'clave'` la contraseña del paso 3. `config.php` está en `.gitignore` y nunca se sube.
6. **Abrir** <http://localhost/Semestral-Hito-1/Proyecto_Semestral/> e iniciar sesión:

   | Rol | Correo | Contraseña |
   | --- | --- | --- |
   | admin | `admin@cafetrack.test` | `Admin2026!` |
   | cocina | `cocina@cafetrack.test` | `Cocina2026!` |
   | usuario (cliente) | `diego.quintero@cafetrack.test` (u otro cliente del seed) | `Cliente2026!` |

   Estas cuentas son **solo para pruebas locales**; no son las credenciales de la base de datos.
7. **Verificar:** en *Panel Cocina* el pedido **PED-3103** (urgente, 13:30) debe aparecer antes que **PED-3102** (normal, 11:45).

**Si algo falla:**

* *“No fue posible conectar con el sistema”*: MySQL está apagado o la clave de `config.php` no coincide con la de `usuario.sql`. El detalle técnico queda en el log de errores de Apache/PHP.
* *Tildes con símbolos raros*: faltó `--default-character-set=utf8mb4` al ejecutar los scripts.
* *Base ya instalada antes del cambio de prioridad*: ejecutar `sql/cambio_requerimiento.sql`.

## Respaldo y restauración

```bat
mysqldump -u root -p --databases cafetrack_db --routines --triggers --single-transaction --default-character-set=utf8mb4 --result-file=respaldo_cafetrack_AAAAMMDD.sql
mysql -u root -p --default-character-set=utf8mb4 < respaldo_cafetrack_AAAAMMDD.sql
```

La explicación de cada opción y la evidencia de una restauración exitosa están en [`docs/respaldo.md`](Proyecto_Semestral/docs/respaldo.md).

## Documentación del Hito #3

| Documento | Contenido |
| --- | --- |
| [`docs/informe_final.pdf`](Proyecto_Semestral/docs/informe_final.pdf) | Informe final: ER, diccionario, mapa OWASP, permisos, pruebas, instalación, reflexiones |
| [`docs/pruebas_seguridad.pdf`](Proyecto_Semestral/docs/pruebas_seguridad.pdf) | 16 casos de prueba de seguridad con capturas |
| [`docs/auditoria_seguridad.md`](Proyecto_Semestral/docs/auditoria_seguridad.md) | Inventario de consultas preparadas, XSS y matriz de acceso |
| [`docs/diccionario_datos.md`](Proyecto_Semestral/docs/diccionario_datos.md) · [`docs/diagrama_er.png`](Proyecto_Semestral/docs/diagrama_er.png) | Modelo de datos |
| [`docs/respaldo.md`](Proyecto_Semestral/docs/respaldo.md) | Respaldo y restauración |
| [`docs/bitacora.md`](Proyecto_Semestral/docs/bitacora.md) | Bitácora de las cuatro sesiones del Hito #3 |

## Declaración de uso de herramientas de apoyo e IA

Herramientas usadas en el Hito #3:

* **Git y GitHub:** ramas por integrante y Pull Requests revisados.
* **XAMPP (Apache, PHP, MariaDB), MySQL Workbench y Visual Studio Code.**
* **Microsoft Edge en modo headless:** generó las capturas y los PDF a partir de HTML.
* **Asistente de IA (Claude, de Anthropic):** sirvió de apoyo para:
  * revisar el código y proponer correcciones;
  * redactar la documentación (bitácora, informe, plan de pruebas y este README);
  * automatizar las pruebas con `curl` sobre una base de datos de prueba.

Todo lo generado con apoyo de la IA fue leído, ejecutado y verificado por el equipo antes de integrarlo, y cada integrante puede explicar y modificar cualquier parte del sistema. Las pruebas de seguridad y la restauración del respaldo se ejecutaron de verdad sobre el sistema; los resultados documentados son los obtenidos, no supuestos.

---

# Historial del Hito #2

**CafeTrack** es una aplicacion web interactiva orientada a la gestion y seguimiento de pepdidos en cafeteria, EN este **Hito #2**, el sistema evoluciono desde maquetas estaticas en HTML5 hacia una arquitectura modular en **PHP**, integrando programcion orientada a objetos POO, validacion avanzada de datos en el servidor, gestion de sesiones por roles y estrictos controles de seguridad.

---

Francisco Quiñones Rama: `fransisco/Diseno`

## Objetivo:
Migrar la maqueta HTML del Hito #1 a PHP manteniendo el aspecto original, centralizar las partes repetidas del sitio con includes, mostrar un menu distinto segun el rol, generar listados con datos de demostracion y construir los dos GET (busqueda y flitro combinado).

## Que se hizo?
Las 10 paginas pasaron de .html a .php con 'git mv', para que Git las registre como renombraos y no como archivos nuevos. Se actualizaron todos los enlaces 'href' y los 'action' que apuntaban a .html, y se verifico con 'Select-String' que no quedara ninguna referencia. Tambien se corrigio '<time datetime="7:00">' por 'datetime=19:00' es decir formato 24 horas.

Eric Alveo Rama: `eric/desarrollo`

## Objetivo:
Desarrollar la parte de backend del Hito #2: Scripts de procesamiento (`procesar_login.php`, `procesar_registro.php`, `procesar_principal`), clases de validacion (`Usuario`, `Pedido`), manejo seguro de contraseñas y funciones propias `limpiar()`, `sanear()`, `redirigir()`

## Que se hizo?
**Se agregaron las funciones:**
-`limpiar()`: quita espacios sobrantes.
-`sanear()`: aplica `htmlspecialchars` para imprimir de forma segura.
-`redirigir()`: encia el header `Location` y detiene el script con `exit`.

**Se agregaron clases:**
`Usuario`: nombre (3 a 100 caracteres), correo con `filter_var`, rol permitido (`usuario`, `cocina`, `admin`) y método `verificarClave()`.
`Pedido`(entidad principal): código con formato `ORD-123`, fecha, plato, modalidad y estado con listas blancas (`in_array`), cédula con formato `8-888-8888`, cantidad de 1 a 5, hora de retiro entre 07:00 y 16:00 y alergias de hasta 200 caracteres.

**Se agregaron scripts de procesamiento:**
`procesar_login.php`: busca el usuario por correo y usa `password_verify`. Muestra un mensaje genérico ("Credenciales incorrectas") para no revelar si falló el correo o la clave. Usa `session_regenerate_id(true)` al iniciar sesión.
`procesar_registro.php`: valida cédula, rol (lista blanca que traduce 1, 2 y 3 a un rol) y clave, y genera el hash con `password_hash`.
`procesar_principal.php`: traduce los códigos del formulario con listas blancas, valida con `filter_var` y con la clase `Pedido`.

--- 

Omar Mojica Rama: `omar/Calidad`

## Objetivo:
Desarrollar la parte de calidad del Hito #2: validacion de datos con una clase Validador, revision de seguridad del sitio, token CSRF (bonus) y documentacion de pruebas.

## Que se hizo
**Clase Validador (clases/Validador.php), con métodos encadenables:** 
`texto()`: lee un campo de $_POST o $_GET y garantiza que sea una cadena, para descartar arreglos manipulados. 
`requerido()`, `longitud()`, `correo()` `(con filter_var)`, `cedula()`, `rango()` y `fecha()`. 
`listaBlanca()`: valida con in_array. 
`regla()`: aplica una regla de negocio con su propio mensaje. 
`esValido()` y `errores()`: devuelven el resultado de la validación.

**Integración en los scripts de procesamiento:** 
`procesar_login.php`: lectura segura con Validador::texto, validación de correo y contraseña, y verificación de credenciales solo si no hay errores. 
`procesar_principal.php`: plato y modalidad con listaBlanca, cantidad con rango (1 a 5) y hora de retiro con regla (07:00 a 16:00). Después sigue la segunda capa de la clase Pedido. 
`procesar_registro.php`: se indicó migrar la lectura de campos y las validaciones (nombre, correo, cédula, rol y contraseña) al Validador. 

**Seguridad:**
Constante de acceso: las páginas públicas definen `define('ACCESO', true);` y los archivos internos de includes/, clases/ y config/ empiezan con `defined('ACCESO') or die('Acceso denegado');`.
`.htaccess con Require all denied en includes/, clases/ y config/`, para que esos archivos den 403 si se abren por URL. 
Salida escapada con `htmlspecialchars` (ya existía en `mostrar_errores()` y `sanear()`). 
Datos sensibles solo por POST: registro, login y pedido usan `method="post"`. 

**Bonus CSRF (includes/csrf.php):**
Funciones `csrf_token()`, `csrf_campo()` y `csrf_valido()` (con `hash_equals`). 
`csrf_campo()` dentro de los formularios de `login.php`, `registro.php`, `recuperar.php`, `principal-formulario.php` y `secundaria-formulario.php`.
`csrf_valido()` al inicio de `procesar_login.php`, `procesar_registro.php` y `procesar_principal.php`. 

Sergio Ceballos Rama: `sergio/repo`

## Objetivo
Crear la bitacora (`docs/bitacora`) y la matriz de responsabilidades, reorganizar las carpetas segun la seccion 6, integrar los Pull Requests y controlar y revisar todos los commits, crear `config/datos_demo.php` con los arreglos de las entidades, incluyendo los 3 registros dictados en la clase, crear la calse `categoria` y `procesar_secundaria.php` y dividir y asigar una area para cada integrante.

## Que se hizo?

**Organizacion**
Se creo la carpeta `docs/` donde se encuentran los archivos .pdf y .md solicitados en la guia del Hito #2 (Tranzabilidad, bitacora, plan de pruebas e informe tecnico).

**Repositorio**
Se administraron las ramas de cada integrante, los Pull Requests y se reviso y controlo constantemente el historial de commits

**Datos**
Se implementaron `datos_demo.php` con los arreglos de las dos entidades para el uso de la clase `Categoria`

**Codigo**
Creacion de la clase `Categoria` y `procesar_secundaria.php`.