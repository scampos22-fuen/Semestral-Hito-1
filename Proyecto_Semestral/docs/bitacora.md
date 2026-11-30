# Bitácora de Desarrollo y Control de Avances

**Proyecto:** CafeTrack · Hito #2  
**Materia/Entorno:** Desarrollo Web / PHP Backend  
**Repositorio Principal:** Proyecto Semestral CafeTrack  

---

## 1. Equipo de Trabajo y Roles Asignados

| Integrante | Rol Principal | Responsabilidades Clave |
| :--- | :--- | :--- |
| **Sergio Ceballos** | Líder de Proyecto / Documentador / Integrador | Organización y asignación de tareas, orientación técnica al equipo, creación del repositorio, jerarquía de archivos, gestión de Pull Requests, supervisión de commits, carga de activos/imágenes y elaboración de la presentación ejecutiva para demostración en clase. |
| **Francisco Quiñones** | Integrante 2: Diseño & UX (PHP) | Migración del maquetado a PHP, desarrollo del sistema de `includes`, menú según rol, listados con paginación dinámica y formularios GET (`buscar.php` y `filtrar.php`). |
| **Eric Alveo** | Integrante 3: Desarrollo Backend PHP | Desarrollo de la lógica de procesamiento POST, clases de entidad (`Usuario`, `Pedido`), funciones auxiliares de saneamiento, hash seguro de contraseñas y manejo de sesiones. |
| **Omar Mojica** | Integrante 4: Calidad, Seguridad & Pruebas | Implementación de la clase `Validador`, seguridad de archivos (`ACCESO`, `.htaccess`), protección contra vulnerabilidades (XSS, CSRF Token), pruebas de datos e informe de calidad. |

---

## 2. Jerarquía de Archivos y Arquitectura del Proyecto

Bajo la gestión de la arquitectura realizada por **Sergio Ceballos**, se estructuró el repositorio para separar responsabilidades de diseño, lógica backend, configuraciones y assets visuales:

```text
Proyecto_Semestral/
├── css/
│   └── estilos.css                # Estilos visuales del sistema
├── images/                         # Recursos gráficos organizados e integrados
├── config/
│   ├── config.php                 # Configuración global y rol de sesión
│   ├── datos_demo.php             # Arreglo de pedidos de demostración
│   └── usuarios_demo.php          # Credenciales iniciales simuladas
├── includes/
│   ├── .htaccess                  # Bloqueo de acceso directo HTTP (403)
│   ├── encabezado.php             # HTML head, header global y session_start()
│   ├── menu.php                   # Renderizado dinámico del menú según rol
│   ├── pie.php                    # Pie de página global
│   ├── funciones.php              # Funciones auxiliares globales y de formateo
│   └── csrf.php                   # Funciones para generación y validación CSRF
├── clases/
│   ├── .htaccess                  # Bloqueo de acceso directo HTTP (403)
│   ├── Usuario.php                # Clase POO para gestión de usuarios
│   ├── Pedido.php                 # Clase POO para entidad de pedidos
│   └── Validador.php              # Clase para validaciones del lado del servidor
├── procesar_login.php             # Script procesador de inicio de sesión (POST)
├── procesar_registro.php          # Script procesador de registro de usuarios (POST)
├── procesar_principal.php         # Script procesador de creación/edición de pedido (POST)
├── procesar-secundario.php        # Script procesador de formulario secundario (POST)
├── principal-listado.php          # Vistas con paginación y datos dinámicos
├── buscar.php                     # Búsqueda GET (plato / número de pedido)
├── filtrar.php                    # Filtro GET combinado (modalidad y estado)
└── README.md                      # Documentación del proyecto
```

---

## 3. Registro Detallado de Actividades por Integrante

### 3.1. Sergio Ceballos (Liderazgo, Gestión Git, Documentación & Presentación)
- **Organización y Orientación:** Coordinó el reparto de responsabilidades entre los integrantes del equipo y brindó soporte continuo para solventar dudas de desarrollo e integración.
- **Estructuración del Repositorio:** Creó el repositorio oficial del proyecto, definió la jerarquía de carpetas y estableció las normas de codificación.
- **Control de Versiones (Git Supervisor):** 
  - Supervisó y revisó los commits de cada rama temática (`fransisco/Diseno`, `eric/desarrollo`, `omar/Calidad`).
  - Gestionó y aprobó los Pull Requests (PR) para la integración limpia en la rama principal (`main`).
  - Realizó commits de ordenamiento, carga de activos visuales y organización de imágenes del proyecto.
- **Documentación y Presentación:** Elaboró la documentación ejecutiva del proyecto y diseñó la presentación multimedia destinada a la demostración en clase.

---

### 3.2. Francisco Quiñones (Integrante 2: Diseño & Experiencia de Usuario)
- **Migración a PHP:** Convirtió 10 páginas `.html` del Hito #1 a `.php` utilizando `git mv` para mantener el historial de versión.
- **Mantenimiento de Includes:**
  - `config.php`: Centralización de la variable `$rol`.
  - `encabezado.php` & `pie.php`: Reutilización de fragmentos HTML con soporte para `$titulo` y `$descripcion` sanitizados con `htmlspecialchars`.
  - `menu.php`: Menú dinámico adaptado según el rol (`visitante`, `usuario`, `admin`).
- **Funciones Propias (`includes/funciones.php`):**
  - `formatear_fecha()`: Conversión de fechas a formato legible (`DD/MM/AAAA HH:MM AM/PM`).
  - `mostrar_errores()`: Renderizado de arreglos de error dentro de la plantilla.
  - `paginar()`: Cálculo numérico de páginas con `array_slice` y ajuste de rangos con `min(max(...))`.
- **Formularios GET:**
  - `buscar.php`: Búsqueda por coincidencia parcial (`stripos`), recortado a 50 caracteres y preservación del parámetro en paginación (`http_build_query`).
  - `filtrar.php`: Filtros combinados (Modalidad y Estado) validados con listas blancas (`in_array`). Preservación de selección con atributo `selected`.

---

### 3.3. Eric Alveo (Integrante 3: Desarrollo Backend PHP)
- **Funciones Backend Auxiliares:**
  - `limpiar()`: Eliminación de espacios sobrantes en cadenas.
  - `sanear()`: Escapado de caracteres especiales (`htmlspecialchars`).
  - `redirigir()`: Envío del encabezado `Location` con interrupción `exit`.
- **Programación Orientada a Objetos (POO):**
  - **Clase `Usuario`:** Encapsulamiento de datos (nombre, correo, rol y verificación de clave).
  - **Clase `Pedido`:** Encapsulamiento del pedido (código `ORD-123`, plato, modalidad, estado, cédula, cantidad de 1 a 5, hora de retiro de 07:00 a 16:00 y campo de alergias).
- **Procesamiento de Formularios (POST):**
  - `procesar_login.php`: Autenticación mediante `password_verify` y regeneración de ID de sesión (`session_regenerate_id(true)`).
  - `procesar_registro.php`: Creación de usuarios aplicando `password_hash`.
  - `procesar_principal.php`: Procesamiento seguro de pedidos mediante la clase `Pedido`.
- **Credenciales Demo:** Configuración de `config/usuarios_demo.php` con contraseñas encriptadas para pruebas iniciales.

---

### 3.4. Omar Mojica (Integrante 4: Calidad, Seguridad & Pruebas)
- **Clase `Validador` (`clases/Validador.php`):**
  - Implementación de un patrón fluent (métodos encadenables) para validación de datos del lado del servidor: `texto()`, `requerido()`, `longitud()`, `correo()`, `cedula()`, `rango()`, `fecha()`, `listaBlanca()` y `regla()`.
- **Mecanismos de Protección y Seguridad:**
  - **Constante de Acceso:** Uso de `define('ACCESO', true)` en páginas públicas y verificación `defined('ACCESO') or die('Acceso denegado')` en módulos internos.
  - **Configuración Server-Side:** Adición de `.htaccess` en directorios sensibles (`includes/`, `clases/`, `config/`) con la directiva `Require all denied`.
  - **Módulo CSRF (`includes/csrf.php`):** Implementación de funciones `csrf_token()`, `csrf_campo()` y `csrf_valido()` (con comparación mediante `hash_equals`).
- **Pruebas y Matriz de Validación:** Integración de la validación en scripts POST/GET e informe formal de calidad.

---

## 4. Matriz Resumen de Validaciones del Sistema

| Campo | Regla Aplicada | Ubicación de Validación |
| :--- | :--- | :--- |
| **Nombre** | Obligatorio (3 a 80/100 caracteres) | `Validador` / Clase `Usuario` |
| **Correo Electrónico** | Obligatorio, sintaxis `filter_var` | `Validador` / Clase `Usuario` |
| **Cédula** | Formato Panameño (ej. `8-888-8888`) | `Validador` / Clase `Pedido` |
| **Rol de Usuario** | Lista blanca (`usuario`, `cocina`, `admin`) | `Validador` / Clase `Usuario` |
| **Contraseña** | Longitud segura (8 a 50 caracteres), Hash BCRYPT | `Validador` / `procesar_registro.php` |
| **Plato y Modalidad** | Lista blanca de valores permitidos | `Validador` / Clase `Pedido` |
| **Cantidad** | Entero dentro del rango $1 \le x \le 5$ | `Validador` / Clase `Pedido` |
| **Hora de Retiro** | Formato HH:MM (Entre 07:00 y 16:00) | `Validador` / Clase `Pedido` |
| **Token CSRF** | Coincidencia exacta con token de `$_SESSION` | `csrf_valido()` en scripts `procesar_*.php` |

---

## 5. Historial de Incidencias Técnicas y Soluciones

```text
+-------------------------------------------------------+-------------------------------------------------------+-------------------------------------------------------+
| Incidencia Detectada                                  | Causa Raíz                                            | Solución Implementada                                 |
+-------------------------------------------------------+-------------------------------------------------------+-------------------------------------------------------+
| Error 403 al ejecutar 'git push'                      | Credenciales desactualizadas guardadas en Windows     | Limpieza en Administrador de Credenciales y reauth.   |
| Discrepancia en rutas entre Windows y Linux (CSS)     | Nombre de carpeta en mayúsculas 'CSS' vs 'css/'       | Unificación de nomenclatura en minúsculas en Git.     |
| Archivos de 'includes/' con peso 0 bytes              | Creación con PowerShell sin guardar buffer de código  | Edición, guardado explícito y verificación de tamaño. |
| Inyección de Scripts en Búsqueda                      | Cadenas no escapadas en salidas HTML                  | Sanitización global con htmlspecialchars.             |
| Acceso no autorizado a archivos de configuración      | Falta de restricción en servidor web                  | Implementación de .htaccess y constante ACCESO.       |
| Incompatibilidad de entrada tipo Array (ej. texto[])  | Manipulación de parámetros GET/POST                   | Filtrado inicial estricto con Validador::texto().     |
+-------------------------------------------------------+-------------------------------------------------------+-------------------------------------------------------+
```

---

## 6. Estado Final y Próximos Pasos (Hito #3)

1. **Persistencia de Datos:** Migrar los datos encriptados e simulados en `datos_demo.php` a una base de datos relacional (MySQL / MariaDB).
2. **Control de Errores Visuales:** Integrar el arreglo `$errores` retornado por `Validador` directamente sobre la interfaz de los formularios POST, manteniendo los campos válidos pre-llenados (`$viejo`).
3. **Cierre de Sesión:** Implementar script `logout.php` con destrucción completa de variables de sesión (`session_destroy`).

---
---

# Bitácora del Hito #3 — Persistencia con MySQL

**Proyecto:** CafeTrack · Hito #3 (Sistema conectado a MySQL de forma segura)

## Roles rotados del Hito #3

| Integrante | Rol en el Hito #3 | Rama | Prioridad que lidera |
| :--- | :--- | :--- | :--- |
| **Eric Alveo** | Desarrollo (PHP y MySQL) — base del repositorio y diseño de datos | `eric/desarrollo` | 1 · Semana 13 |
| **Francisco Quiñones** | Conexión segura y base del CRUD | `fransisco/Diseno` | 2 · Semana 14 |
| **Sergio Ceballos** | Seguridad, roles, auditoría y procedimientos | `sergio/repo` | 3 · Semana 15 |
| **Omar Mojica** | UX/UI, pruebas de seguridad, respaldo e informe | `omar/Calidad` | 4 · Semana 16 |

## Sesión 1 — 28/11/2026 · Base del repositorio y diseño de datos

* **Participantes:** Eric Alveo (responsable de la Prioridad 1).
* **Rama:** `eric/desarrollo` (actualizada con `main` antes de empezar).

**Qué se hizo:**

1. `.gitignore` creado **antes** de cualquier archivo de configuración: bloquea `config/config.php`, `*.log` y `*.sql.bak`.
2. Estructura oficial de carpetas: `sql/`, `img/`; `CSS/` renombrada a `css/` (el enlace de `encabezado.php` ya apuntaba a `css/estilos.css` y en Linux fallaba por la mayúscula) y `Bitacora.md` renombrada a `bitacora.md`.
3. `config/config.example.php` con valores ficticios (`host`, `bd`, `usuario`, `clave`).
4. `sql/schema.sql` con 7 tablas en 3FN: `roles`, `usuarios`, `categorias`, `productos`, `pedidos`, `pedido_detalle` (N:M) y `auditoria`.
5. `sql/usuario.sql`: usuario `cafetrack_app` con solo `SELECT`, `INSERT`, `UPDATE`, `DELETE` y `EXECUTE` sobre `cafetrack_db`.
6. `docs/diagrama_er.png`, `docs/diccionario_datos.md` y la plantilla `docs/matriz_responsabilidades.pdf`.

**Decisiones tomadas:**

* **Entidad principal:** `pedidos`. **Segunda entidad:** `productos`. **N:M:** `pedido_detalle` (un pedido tiene varios productos y un producto está en muchos pedidos).
* **Campo especial** `modalidad` y **regla de negocio** (retiro entre 07:00 y 16:00, máximo 5 unidades) quedan como `CHECK` en la base de datos, además de la validación en PHP.
* La cédula del cliente no se guarda en `pedidos` (se obtiene con `JOIN usuarios`) para cumplir 3FN.
* `ON DELETE RESTRICT` en casi todas las llaves para no perder historial; solo `pedido_detalle → pedidos` usa `CASCADE`.

**Problemas encontrados:**

* La clase `Pedido` del Hito #2 guarda la cédula y un solo plato por pedido; en la base de datos el pedido apunta al usuario y los platos van en `pedido_detalle`. Francisco debe adaptar el CRUD a esta estructura.
* El tope de 5 unidades **por pedido completo** no se puede hacer con un `CHECK` (suma varias filas): queda para la validación en PHP y el procedimiento con transacción de Sergio.

**Pruebas:** `schema.sql` y `usuario.sql` se ejecutaron dos veces seguidas sobre un MariaDB 10.11 vacío sin errores; se comprobaron los `CHECK`, las llaves foráneas y que `cafetrack_app` no puede hacer `DROP` ni `CREATE`.

**Pendiente (siguiente prioridad):**

* Francisco: clase `Conexion`, `sql/seed.sql` (debe insertar primero los 3 roles y las categorías, y los 5 registros dictados en clase) y CRUD de pedidos y productos.
* Equipo: asignar revisor y fecha límite a cada tarea en la matriz de responsabilidades.
* Exportar el modelo también desde MySQL Workbench (Database → Reverse Engineer sobre `cafetrack_db`) para entregar el `.mwb`.

## Sesión 2 — 28 y 29/11/2026 · Conexión segura y base del CRUD

* **Participantes:** Francisco Quiñones (responsable de la Prioridad 2).
* **Rama:** `fransisco/Diseno` (actualizada con `main` después del merge del PR de Eric).

**Qué se hizo:**

1. `clases/Conexion.php`: conexión única con PDO (`ERRMODE_EXCEPTION`, `FETCH_ASSOC`, `EMULATE_PREPARES` desactivado). Ante cualquier fallo, el detalle va a `error_log()` y el usuario solo ve "No fue posible conectar con el sistema".
2. `sql/seed.sql`: 3 roles, 7 usuarios, 5 categorías, 8 productos y los **5 registros dictados en clase** (`PED-3101` a `PED-3105`) con su detalle en `pedido_detalle`.
3. CRUD de **productos** (segunda entidad): `productos-listado.php`, `secundaria-formulario.php`, `procesar-secundaria.php` y `procesar-eliminar-producto.php`, con las clases `Producto`, `ProductoBD` y `Categoria`.
4. CRUD de **pedidos** (entidad principal): `principal-listado.php`, `principal-detalle.php`, `principal-formulario.php`, `procesar_principal.php` y `procesar-eliminar-pedido.php`, con la clase `PedidoBD`.
5. Dos consultas con `JOIN`: el listado de productos muestra el nombre de la categoría (`ProductoBD::listar()`) y el listado de pedidos es un reporte sobre la tabla intermedia `pedido_detalle` con cliente, productos y total (`PedidoBD::listar()`).

**Decisiones tomadas:**

* Los registros dictados no cabían en el schema de la Prioridad 1, así que se ajustó `pedidos`:
  * `codigo` acepta `PED-3101` (y `ORD-123` del Hito #2).
  * Estados nuevos: `Pendiente`, `En preparación`, `Listo`, `Entregado`, `Cancelado`.
  * "Para llevar (tel. …)" y "En local (mesa …)" se separaron en `modalidad` + `telefono_contacto` / `mesa`, con un `CHECK` que exige el dato correcto según la modalidad (campo especial).
* `<u>Café</u> Express S.A.` se guarda tal cual en la BD; se escapa con `htmlspecialchars()` (`sanear()`) al mostrarlo.
* Insertar un pedido usa una transacción PDO (`beginTransaction` / `commit` / `rollBack`) porque escribe en `pedidos` y `pedido_detalle`.
* En la edición de un pedido solo cambian modalidad, contacto, hora, estado y alergias; el cliente y los productos se mantienen.
* Eliminar siempre es por `POST` con token CSRF y `confirm()`. Si un producto tiene pedidos, la FK `RESTRICT` lo impide y se muestra "tiene pedidos relacionados".

**Problemas encontrados:**

* `procesar-secundaria.php` del Hito #2 tenía variables mal escritas (`$erroes`), rutas rotas (`include/`, `secundaria_forulario.php`) y no se usaba desde el formulario: se reescribió.
* `procesar_principal.php` daba error fatal porque faltaba `require_once` de `ProductoBD`: se detectó en las pruebas y se corrigió antes del commit.
* Al probar con `curl` en Windows, la `é` se enviaba en Latin-1 y MySQL la rechazaba; el sistema mostró el mensaje genérico y registró el detalle en el log (comportamiento correcto). Con UTF-8, como envía el navegador, funciona.

**Pruebas:** instalación desde cero (`usuario.sql` → `schema.sql` → `seed.sql`) sin errores y con `ñ`, `ú`, `'`, `&` y `<u>` íntegros. CRUD completo de productos y pedidos probado contra MariaDB 10.11: inserción, edición, validaciones (hora 17:00, cantidad 6, cédula inexistente, mesa o teléfono faltante, estado fuera de lista), XSS escapado, borrado por GET sin efecto, borrado con dependencias con mensaje claro y borrado en cascada de las líneas del pedido.

**Pendiente (siguientes prioridades):**

* Sergio: verificar el rol en el servidor en cada página del CRUD (hoy no se verifica), auditoría, procedimientos y el cambio de prioridad (`ALTER TABLE` + `ORDER BY`).
* Omar: pasar la paginación de `paginar()` a `LIMIT`/`OFFSET`, adaptar `buscar.php` y `filtrar.php` a la BD (todavía usan `datos_demo.php` y los estados viejos) y revisar la confirmación de borrado.

## Sesión 3 — 29/11/2026 · Seguridad, roles, auditoría y procedimientos

* **Participantes:** Sergio Ceballos (responsable de la Prioridad 3).
* **Rama:** `sergio/repo` (creada desde `main` después del merge del PR de Francisco).

**Qué se hizo:**

1. **Autenticación contra MySQL:** `clases/UsuarioBD.php`, login con `password_verify()`, mensaje único "Correo o contraseña incorrectos", `session_regenerate_id(true)`, registro con `password_hash()` y `logout.php` (POST + CSRF, `session_destroy()` y borrado de la cookie).
2. **Control de acceso en el servidor:** `includes/seguridad.php` con `requerir_rol()` al inicio de cada página y acción. Sin sesión redirige al login; con rol insuficiente responde 403. Matriz aplicada en `docs/auditoria_seguridad.md` (sección 5).
3. **Auditoría:** `clases/Auditoria.php` registra INSERTAR / ACTUALIZAR / ELIMINAR de pedidos y productos, registro de usuarios, INICIO_SESION, CIERRE_SESION y LOGIN_FALLIDO. `auditoria.php` (solo admin) muestra las últimas acciones.
4. **Procedimientos almacenados** (`sql/procedimientos.sql`): `sp_registrar_pedido`, con transacción (`START TRANSACTION` / `COMMIT` / `ROLLBACK` + `RESIGNAL`), stock y `FOR UPDATE`; y `sp_resumen_ventas`, reporte por fechas. Se invocan con `CALL` preparado desde `PedidoBD::insertar()` y `reporte.php`.
5. **Inyección SQL y XSS:** revisión del 100 % de las consultas (21 sentencias preparadas, 0 concatenadas), lista blanca para el `ORDER BY` de productos y revisión de que toda salida pase por `sanear()`. Resultado en `docs/auditoria_seguridad.md`.
6. **Cambio de requerimiento de la semana 15:** columna `prioridad` (`normal` / `urgente`) con `ALTER TABLE` en `schema.sql`, `UPDATE` en `seed.sql` (PED-3103 urgente), script `sql/cambio_requerimiento.sql` para bases ya instaladas y cola de cocina con `ORDER BY CASE WHEN prioridad = 'urgente' THEN 0 ELSE 1 END, hora_retiro`.

**Decisiones tomadas:**

* El registro público ya no deja elegir el rol (antes cualquiera podía registrarse como administrador): siempre crea clientes.
* El cliente solo ve y crea **sus** pedidos: se ignora la cédula que envíe y el detalle de un pedido ajeno se responde como "no existe".
* Solo cocina y admin fijan la prioridad; el pedido de un cliente siempre queda `normal`.
* Un error al escribir en la auditoría no interrumpe la acción del usuario: queda en `error_log()`.
* Los mensajes de `SIGNAL` del procedimiento (SQLSTATE 45000) sí se muestran al usuario porque son textos propios; cualquier otro error de MySQL se muestra genérico.

**Problemas encontrados:**

* `encabezado.php` no cargaba `csrf.php` y el botón "Cerrar sesión" del menú fallaba en páginas como `index.php`: se incluyó desde el encabezado.
* Al reemplazar el método `insertar()` con un script, una ruta `/tmp` distinta entre Git Bash y PHP dejó el método vacío; se detectó al revisar el diff y se repuso antes del commit.
* Algunas ediciones cambiaban los saltos de línea (CRLF ↔ LF) y el diff mostraba el archivo completo; se restauró el formato original de cada archivo.

**Pruebas:**

* Inyección `' OR '1'='1` en el login, en el `ORDER BY` y en las fechas del reporte: sin efecto.
* Las 8 páginas y las 4 acciones POST, probadas con visitante, cliente, cocina y admin.
* Auditoría con 12 acciones distintas.
* `ROLLBACK` del procedimiento ante stock insuficiente, hora inválida y código duplicado.
* **Prueba obligatoria del cambio:** el pedido urgente de las 13:30 (PED-3103) aparece antes que el normal de las 11:45 (PED-3102).

**Pendiente (Prioridad 4, Omar):**

* Pasar la paginación de `paginar()` a `LIMIT`/`OFFSET` y adaptar `buscar.php` y `filtrar.php` a la BD (todavía usan `datos_demo.php`).
* Plan de pruebas de seguridad (12 casos con capturas) usando `docs/auditoria_seguridad.md` como base, respaldo con `mysqldump` e informe final.
* Agregar a la instalación el paso `procedimientos.sql` (va después de `seed.sql`).

## Sesión 4 — 29/11/2026 · UX/UI, pruebas de seguridad, respaldo e informe final

* **Participantes:** Omar Mojica (responsable de la Prioridad 4).
* **Rama:** `omar/Calidad` (actualizada con `main` después del merge del PR de Sergio).

**Qué se hizo:**

1. **Integración visual:**
   * `index.php` muestra el menú en vivo desde MySQL, con el estado Disponible, Últimas unidades o Agotado según el stock.
   * La cola de cocina muestra el nombre del cliente y resalta los urgentes.
   * Nuevos estilos para mensajes, botón de eliminar y paginación, con la misma paleta y tipografía del Hito #1 (prefijo `eq04-`).
2. **Buscador, filtros y paginación contra MySQL:**
   * `PedidoBD::contar()` y `PedidoBD::buscar()` usan un `WHERE` parametrizado (texto, modalidad, estado) y `LIMIT`/`OFFSET` enlazados como `PDO::PARAM_INT`.
   * `buscar.php` y `filtrar.php` dejaron `datos_demo.php` (que se eliminó) y ahora exigen sesión.
   * La tabla de pedidos se comparte en `includes/tabla_pedidos.php`.
3. **Eliminaciones y errores:**
   * `exigir_post()` responde 405 si un borrado llega por GET.
   * Al intentar borrar un producto con pedidos aparece un mensaje con el número de pedidos y la sugerencia de dejar su stock en 0.
   * `includes/errores.php` apaga `display_errors` y muestra una página genérica ante excepciones.
   * Si MySQL está caído, el sistema muestra una página 503 con el diseño del sitio.
4. **Respaldo:** `docs/respaldo.md` documenta los comandos exactos de `mysqldump` y `mysql`, con la evidencia de una restauración real (`DROP DATABASE` → restaurar → verificar).
5. **Pruebas de seguridad:** `docs/pruebas_seguridad.pdf` con 16 casos (se pedían 12) y sus capturas.
6. **Informe final:** `docs/informe_final.pdf` (7 páginas), con mapa OWASP archivo:línea, matriz de permisos y reflexiones. También se actualizó el `README.md` con el manual de instalación y la declaración de uso de IA.

**Decisiones tomadas:**

* Buscar y filtrar pedidos ahora requiere sesión: con datos reales, un visitante no debe ver pedidos ajenos. Los enlaces se movieron a la parte del menú para usuarios con sesión.
* Página fuera de rango (`?pagina=999`) se ajusta a la última; `?pagina=abc` o negativa se trata como la 1.
* Los `%` y `_` que escribe el usuario en el buscador se escapan para que `LIKE` los busque como texto.
* Las fuentes HTML de los PDF quedan en `docs/fuentes/` para que cualquiera pueda corregirlos y regenerarlos.

**Problemas encontrados:**

* `display:flex` en la celda de acciones rompía los bordes de la tabla; se detectó en las capturas y se corrigió con `display: table-cell`.
* Un comentario HTML de `panel.php` repetía `<u>Café</u>` sin escapar en el código fuente de cada fila. No se veía en pantalla, pero confundía la revisión; se cambió por un comentario PHP.
* MariaDB 10.11.16 agrega a los respaldos una línea `/*M!999999\- enable the sandbox mode */` que el cliente de MySQL 8 no entiende; quedó documentado en `respaldo.md`.

**Pruebas:**

* Recorrido de las 24 URL con visitante, cliente, cocina y admin: códigos HTTP correctos y el `error_log` vacío.
* Los 16 casos de seguridad fueron aprobados.
* Respaldo y restauración con conteos idénticos.
* Se repitió la prueba obligatoria: el urgente de las 13:30 (PED-3103) aparece antes que el normal de las 11:45 (PED-3102).

## Cierre del Hito #3

| Requisito | Estado | Evidencia |
| :--- | :-: | :--- |
| BD en 3FN con N:M, `CHECK` y FK | Completo | `sql/schema.sql`, `docs/diagrama_er.png`, `docs/diccionario_datos.md` |
| Usuario de mínimo privilegio y credenciales fuera de Git | Completo | `sql/usuario.sql`, `.gitignore`, `config/config.example.php` |
| Conexión PDO segura y CRUD de dos entidades con JOIN | Completo | `clases/Conexion.php`, `clases/PedidoBD.php`, `clases/ProductoBD.php` |
| Sentencias preparadas, XSS, roles en servidor, CSRF | Completo | `docs/auditoria_seguridad.md`, `docs/pruebas_seguridad.pdf` |
| Auditoría y procedimientos almacenados con transacción | Completo | `clases/Auditoria.php`, `sql/procedimientos.sql` |
| Cambio de requerimiento (prioridad urgente) | Completo | `sql/cambio_requerimiento.sql`, `panel.php` |
| Paginación `LIMIT`/`OFFSET`, borrado por POST, errores amigables | Completo | `includes/funciones.php`, `includes/seguridad.php`, `includes/errores.php` |
| Respaldo y restauración | Completo | `docs/respaldo.md` |
| Informe final y README | Completo | `docs/informe_final.pdf`, `README.md` |

**Pendiente antes de la entrega:**

* Que una persona ajena al equipo siga el manual de instalación y complete la tabla 7.2 del informe (`docs/fuentes/informe_final.html`), luego regenerar el PDF.
* Que cada integrante revise y ajuste su reflexión en la sección 9 del informe.
* Revisión y merge del PR de `omar/Calidad` a `main`.
