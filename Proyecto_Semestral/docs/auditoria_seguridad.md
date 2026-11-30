# Auditoría de seguridad: inyección SQL, XSS y control de acceso — CafeTrack (Hito #3)

**Responsable:** Sergio Ceballos (Prioridad 3) · **Fecha:** 29/11/2026

Este documento registra la revisión del **100 % de las consultas SQL** y de las salidas HTML del proyecto. Sirve de base para el mapa de seguridad OWASP del informe final.

## 1. Inventario de consultas SQL

Todas las consultas están en `clases/` y usan `Conexion::obtener()->prepare()` con parámetros con nombre (`:param`). No hay ninguna llamada a `query()`, `exec()` ni `mysqli_query()` en el proyecto. La conexión tiene `PDO::ATTR_EMULATE_PREPARES => false`, así que los parámetros los separa el propio servidor MySQL.

| Archivo | Método | Operación | Datos del usuario (parámetros) |
| :--- | :--- | :--- | :--- |
| `clases/UsuarioBD.php` | `buscarPorCorreo()` | `SELECT` usuarios + roles (login) | `:correo` |
| `clases/UsuarioBD.php` | `obtener()` | `SELECT` usuarios + roles (perfil) | `:id` (sale de la sesión) |
| `clases/UsuarioBD.php` | `insertar()` | `INSERT` usuarios (registro) | `:rol`, `:nombre`, `:cedula`, `:correo`, `:hash` |
| `clases/PedidoBD.php` | `listar()` | `SELECT` con JOIN a `pedido_detalle` (N:M) | `:todos`, `:usuario` |
| `clases/PedidoBD.php` | `colaCocina()` | `SELECT` cola de cocina | ninguno |
| `clases/PedidoBD.php` | `obtener()` / `lineas()` | `SELECT` un pedido y sus productos | `:id` |
| `clases/PedidoBD.php` | `idClientePorCedula()` | `SELECT` usuarios | `:cedula` |
| `clases/PedidoBD.php` | `siguienteCodigo()` | `SELECT MAX(...)` | ninguno |
| `clases/PedidoBD.php` | `insertar()` | `CALL sp_registrar_pedido(...)` | 9 parámetros `:codigo` … `:alergias` |
| `clases/PedidoBD.php` | `actualizar()` | `UPDATE` pedidos | `:modalidad`, `:telefono`, `:mesa`, `:hora`, `:estado`, `:alergias`, `:id` |
| `clases/PedidoBD.php` | `resumenVentas()` | `CALL sp_resumen_ventas(...)` | `:desde`, `:hasta` |
| `clases/PedidoBD.php` | `eliminar()` | `DELETE` pedidos | `:id` |
| `clases/ProductoBD.php` | `listar()` | `SELECT` con JOIN a categorias | orden por **lista blanca** (ver sección 2) |
| `clases/ProductoBD.php` | `obtener()` | `SELECT` productos | `:id` |
| `clases/ProductoBD.php` | `insertar()` / `actualizar()` | `INSERT` / `UPDATE` productos | `:categoria`, `:nombre`, `:precio`, `:stock`, `:alergenos` (`:id`) |
| `clases/ProductoBD.php` | `eliminar()` | `DELETE` productos | `:id` |
| `clases/Categoria.php` | `listar()` | `SELECT` categorias | ninguno |
| `clases/Auditoria.php` | `registrar()` | `INSERT` auditoria | `:usuario`, `:accion`, `:tabla`, `:registro`, `:detalle`, `:ip` |
| `clases/Auditoria.php` | `ultimos()` | `SELECT` auditoria + usuarios | `:limite` (entero, `PDO::PARAM_INT`) |

**Resultado:** 21 sentencias preparadas y 0 consultas con datos del usuario concatenados o interpolados.

## 2. `ORDER BY` dinámico con lista blanca

Los nombres de columna y la dirección (`ASC`/`DESC`) **no se pueden pasar como parámetros preparados**. En `productos-listado.php` el usuario puede ordenar por columna. La protección funciona así:

1. `productos-listado.php` valida `$_GET['orden']` y `$_GET['dir']` con `in_array(..., true)` contra las claves de `ProductoBD::ORDENES` y `ProductoBD::DIRECCIONES`.
2. `ProductoBD::listar()` vuelve a validar y solo concatena al SQL el **valor fijo** escrito en la constante (`'p.precio'`, `'DESC'`…), nunca el texto que envió el usuario.

| Entrada probada | Resultado |
| :--- | :--- |
| `?orden=precio&dir=desc` | Ordena por precio descendente. |
| `?orden=precio;DROP TABLE productos` | Se ignora: orden por defecto. La tabla sigue intacta. |
| `?orden=(SELECT clave_hash FROM usuarios)` | Se ignora: orden por defecto. |
| `?dir=desc;--` | Se ignora: dirección `ASC`. |
| `?orden[]=x` (arreglo) | Se ignora (`is_string`). |

## 3. Pruebas de inyección SQL en el inicio de sesión

| Correo escrito | Contraseña | Resultado |
| :--- | :--- | :--- |
| `' OR '1'='1` | `' OR '1'='1` | "Correo o contraseña incorrectos." |
| `admin@cafetrack.test' -- ` | `x` | "Correo o contraseña incorrectos." |

**Por qué no funciona el ataque:** el correo viaja como el parámetro `:correo`. MySQL lo trata como un **valor de texto** que se compara completo con la columna `correo`; las comillas y `--` no cambian la estructura de la consulta. Además, aunque se encontrara el usuario, la contraseña se comprueba con `password_verify()` contra el hash.

## 4. XSS: escape de toda salida

Se revisaron todos los `echo` y `<?=` de las páginas. Cada dato variable sale por una de estas vías:

* `sanear()` (`includes/funciones.php`): `htmlspecialchars(…, ENT_QUOTES, 'UTF-8')`. Se usa en todos los textos que vienen de la base de datos o del usuario.
* `(int)` o `number_format()`: ids, cantidades y precios.
* Textos fijos del programa (por ejemplo, `"Mis Pedidos"`).

Prueba: el cliente `<u>Café</u> Express S.A.` (registro dictado `PED-3104`) y un producto llamado `<script>alert(1)</script>` se muestran como texto en el listado, el detalle, el panel de cocina y la auditoría.

## 5. Control de acceso en el servidor

Cada página y acción protegida llama a `requerir_rol()` (`includes/seguridad.php`) **al inicio y en cada petición**:

* Sin sesión: redirige a `login.php`.
* Con un rol insuficiente: responde `403 Acceso denegado`.

| Página o acción | usuario | cocina | admin |
| :--- | :-: | :-: | :-: |
| `principal-listado.php` (pedidos) | Solo los suyos | Todos | Todos |
| `principal-detalle.php` | Solo los suyos | Sí | Sí |
| `principal-formulario.php` (crear) | Sí, a su nombre | Sí | Sí |
| `principal-formulario.php?id=` / editar en `procesar_principal.php` | **403** | Sí | Sí |
| `procesar-eliminar-pedido.php` | **403** | **403** | Sí |
| `panel.php` (cola de cocina) | **403** | Sí | Sí |
| `productos-listado.php` | **403** | Sí (solo ver) | Sí |
| `secundaria-formulario.php`, `procesar-secundaria.php`, `procesar-eliminar-producto.php` | **403** | **403** | Sí |
| `reporte.php`, `auditoria.php` | **403** | **403** | Sí |
| `perfil.php` | Sí (su cuenta) | Sí | Sí |

Otras medidas:
* El registro público ya no deja elegir el rol: siempre crea un cliente.
* El cliente no puede crear pedidos a nombre de otra persona, porque se ignora la cédula que envíe.
* Cerrar sesión requiere `POST` con token CSRF.

## 6. Actualización de la Prioridad 4 (Omar Mojica)

Cambios en el inventario de la sección 1 después de migrar el buscador, los filtros y la paginación a MySQL:

| Archivo | Método | Cambio | Parámetros |
| :--- | :--- | :--- | :--- |
| `clases/PedidoBD.php` | `listar()` | **Eliminado**: lo reemplazan `contar()` y `buscar()` con filtros vacíos | — |
| `clases/PedidoBD.php` | `contar()` | **Nuevo**: `SELECT COUNT(*)` con el mismo `WHERE` del buscador | `:todos`, `:usuario`, `:texto`, `:like_codigo`, `:like_cliente`, `:like_producto`, `:modalidad`, `:modalidad_eq`, `:estado`, `:estado_eq` |
| `clases/PedidoBD.php` | `buscar()` | **Nuevo**: página de resultados con `LIMIT :limite OFFSET :offset` | los anteriores, más `:limite` y `:offset` como `PDO::PARAM_INT` |
| `clases/ProductoBD.php` | `contarPedidos()` | **Nuevo**: dependencias del producto en `pedido_detalle` antes de borrarlo | `:id` |

**Resultado actualizado:** 24 sentencias preparadas y 0 consultas con datos del usuario concatenados. En `LIKE` se escapan `%` y `_` con `addcslashes()`, de modo que el usuario no puede convertir su texto en un comodín.

Otras medidas agregadas:

* `buscar.php` y `filtrar.php` ahora exigen sesión (`requerir_rol(ROLES_TODOS)`), y el cliente solo ve sus pedidos.
* `exigir_post()` responde `405` si se abre un script de borrado con GET.
* `includes/errores.php` apaga `display_errors` y muestra una página genérica ante cualquier excepción.

Las pruebas que verifican estas medidas están en `docs/pruebas_seguridad.pdf`.
