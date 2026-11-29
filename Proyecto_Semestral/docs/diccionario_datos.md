# Diccionario de datos — CafeTrack (Hito #3)

**Base de datos:** `cafetrack_db` · **Motor:** MariaDB 10.11 / MySQL 8 · **Juego de caracteres:** `utf8mb4` (`utf8mb4_unicode_ci`) · **Motor de tablas:** InnoDB
**Script de estructura:** [`sql/schema.sql`](../sql/schema.sql) · **Diagrama:** [`docs/diagrama_er.png`](diagrama_er.png)

## Resumen del modelo

| # | Tabla | Tipo de tabla | Relación |
| :-: | :--- | :--- | :--- |
| 1 | `roles` | Catálogo | 1 rol → N usuarios |
| 2 | `usuarios` | Usuarios con su rol | 1 usuario → N pedidos · 1 usuario → N registros de auditoría |
| 3 | `categorias` | Catálogo | 1 categoría → N productos |
| 4 | `productos` | Segunda entidad | N:M con `pedidos` (vía `pedido_detalle`) |
| 5 | `pedidos` | Entidad principal | N:M con `productos` (vía `pedido_detalle`) |
| 6 | `pedido_detalle` | Intermedia N:M | N líneas → 1 pedido · N líneas → 1 producto |
| 7 | `auditoria` | Auditoría | N registros → 1 usuario (opcional) |

**Personalización del Hito #1 reflejada en la estructura:**

* **Campo especial:** `pedidos.modalidad` — solo admite `'Local'` o `'Para llevar'` (`CHECK ck_pedidos_modalidad`). Según la modalidad exige el teléfono (`Para llevar`) o la mesa (`Local`): `CHECK ck_pedidos_modalidad_datos`.
* **Regla de negocio:** la hora de retiro debe estar entre 07:00 y 16:00 (`CHECK ck_pedidos_hora_retiro`) y cada línea de pedido admite de 1 a 5 unidades (`CHECK ck_detalle_cantidad`). El tope de 5 unidades **por pedido completo** no se puede expresar con un `CHECK` (tendría que sumar varias filas), así que se valida en PHP (clase `Pedido`) y en el procedimiento almacenado con transacción.

---

## 1. `roles`

| Tabla | Campo | Tipo | Restricciones | Descripción |
| :--- | :--- | :--- | :--- | :--- |
| `roles` | `id_rol` | `TINYINT UNSIGNED` | `PK`, `AUTO_INCREMENT`, `NOT NULL` | Identificador del rol. |
| `roles` | `nombre` | `VARCHAR(20)` | `NOT NULL`, `UNIQUE`, `CHECK IN ('usuario','cocina','admin')` | Nombre interno del rol, el mismo que usa la clase `Usuario` y la sesión. |
| `roles` | `descripcion` | `VARCHAR(100)` | `NOT NULL` | Texto visible del rol (Cliente, Cocina, Administrador). |

## 2. `usuarios`

| Tabla | Campo | Tipo | Restricciones | Descripción |
| :--- | :--- | :--- | :--- | :--- |
| `usuarios` | `id_usuario` | `INT UNSIGNED` | `PK`, `AUTO_INCREMENT`, `NOT NULL` | Identificador del usuario. |
| `usuarios` | `id_rol` | `TINYINT UNSIGNED` | `NOT NULL`, `FK → roles(id_rol)` `ON DELETE RESTRICT` `ON UPDATE CASCADE` | Rol que define los permisos del usuario. |
| `usuarios` | `nombre` | `VARCHAR(100)` | `NOT NULL`, `CHECK` 3 a 100 caracteres | Nombre completo. |
| `usuarios` | `cedula` | `VARCHAR(12)` | `NOT NULL`, `UNIQUE`, `CHECK REGEXP '^[0-9]{1,2}-[0-9]{3,4}-[0-9]{4}$'` | Cédula panameña (formato `8-888-8888`). |
| `usuarios` | `correo` | `VARCHAR(100)` | `NOT NULL`, `UNIQUE` | Correo de acceso (inicio de sesión). |
| `usuarios` | `clave_hash` | `VARCHAR(255)` | `NOT NULL` | Hash generado con `password_hash()`. Nunca se guarda la contraseña en texto plano. |
| `usuarios` | `activo` | `TINYINT(1)` | `NOT NULL`, `DEFAULT 1`, `CHECK IN (0,1)` | 1 = cuenta habilitada; 0 = desactivada (en lugar de borrarla, para conservar el historial). |
| `usuarios` | `creado_en` | `DATETIME` | `NOT NULL`, `DEFAULT CURRENT_TIMESTAMP` | Fecha y hora de registro. |

## 3. `categorias`

| Tabla | Campo | Tipo | Restricciones | Descripción |
| :--- | :--- | :--- | :--- | :--- |
| `categorias` | `id_categoria` | `SMALLINT UNSIGNED` | `PK`, `AUTO_INCREMENT`, `NOT NULL` | Identificador de la categoría. |
| `categorias` | `nombre` | `VARCHAR(40)` | `NOT NULL`, `UNIQUE`, `CHECK` mínimo 3 caracteres | Nombre de la categoría (Ejecutivo, Sopa del Día, Bebida…). |
| `categorias` | `descripcion` | `VARCHAR(150)` | `NULL` | Descripción opcional. |

## 4. `productos` (segunda entidad)

| Tabla | Campo | Tipo | Restricciones | Descripción |
| :--- | :--- | :--- | :--- | :--- |
| `productos` | `id_producto` | `INT UNSIGNED` | `PK`, `AUTO_INCREMENT`, `NOT NULL` | Identificador del producto. |
| `productos` | `id_categoria` | `SMALLINT UNSIGNED` | `NOT NULL`, `FK → categorias(id_categoria)` `ON DELETE RESTRICT` `ON UPDATE CASCADE` | Categoría a la que pertenece. |
| `productos` | `nombre` | `VARCHAR(100)` | `NOT NULL`, `UNIQUE`, `CHECK` 3 a 100 caracteres | Nombre del plato o bebida. |
| `productos` | `precio` | `DECIMAL(5,2)` | `NOT NULL`, `CHECK BETWEEN 0.50 AND 20.00` | Precio actual en dólares. |
| `productos` | `stock` | `SMALLINT UNSIGNED` | `NOT NULL`, `DEFAULT 0`, `CHECK <= 200` | Unidades disponibles. |
| `productos` | `info_alergenos` | `VARCHAR(150)` | `NOT NULL`, `DEFAULT 'Ninguno'` | Alérgenos que contiene el producto. |
| `productos` | `activo` | `TINYINT(1)` | `NOT NULL`, `DEFAULT 1`, `CHECK IN (0,1)` | 1 = visible en el menú; 0 = retirado. |
| `productos` | `creado_en` | `DATETIME` | `NOT NULL`, `DEFAULT CURRENT_TIMESTAMP` | Fecha de alta. |

## 5. `pedidos` (entidad principal)

| Tabla | Campo | Tipo | Restricciones | Descripción |
| :--- | :--- | :--- | :--- | :--- |
| `pedidos` | `id_pedido` | `INT UNSIGNED` | `PK`, `AUTO_INCREMENT`, `NOT NULL` | Identificador interno del pedido. |
| `pedidos` | `codigo` | `VARCHAR(10)` | `NOT NULL`, `UNIQUE`, `CHECK REGEXP '^(PED|ORD)-[0-9]{3,6}$'` | Código visible del pedido (`PED-3101`, dictado en clase; `ORD-101` del Hito #2), mismo formato que `Pedido::setId()`. |
| `pedidos` | `id_usuario` | `INT UNSIGNED` | `NOT NULL`, `FK → usuarios(id_usuario)` `ON DELETE RESTRICT` `ON UPDATE CASCADE` | Cliente que hizo el pedido. Su cédula se obtiene con `JOIN`. |
| `pedidos` | `fecha` | `DATETIME` | `NOT NULL`, `DEFAULT CURRENT_TIMESTAMP` | Fecha y hora en que se registró el pedido. |
| `pedidos` | `modalidad` | `VARCHAR(20)` | `NOT NULL`, `CHECK IN ('Local','Para llevar')` | **Campo especial asignado:** modalidad de consumo. |
| `pedidos` | `telefono_contacto` | `VARCHAR(8)` | `NULL`, `CHECK REGEXP '^6[0-9]{7}$'` | Teléfono del cliente; obligatorio solo si la modalidad es `Para llevar`. |
| `pedidos` | `mesa` | `TINYINT UNSIGNED` | `NULL`, `CHECK BETWEEN 1 AND 30` | Mesa asignada; obligatoria solo si la modalidad es `Local`. |
| `pedidos` | `hora_retiro` | `TIME` | `NOT NULL`, `CHECK BETWEEN '07:00:00' AND '16:00:00'` | **Regla de negocio:** hora programada de retiro. |
| `pedidos` | `estado` | `VARCHAR(20)` | `NOT NULL`, `DEFAULT 'Pendiente'`, `CHECK IN ('Pendiente','En preparación','Listo','Entregado','Cancelado')` | Estado del pedido (mismos valores que `Pedido::ESTADOS`). |
| `pedidos` | `prioridad` | `VARCHAR(10)` | `NOT NULL`, `DEFAULT 'normal'`, `CHECK IN ('normal','urgente')` | **Cambio de requerimiento (semana 15):** prioridad del pedido. La cola de cocina muestra primero los urgentes y luego ordena por hora de retiro. Solo cocina y admin la pueden fijar. Se agregó con `ALTER TABLE`. |
| `pedidos` | `alergias` | `VARCHAR(200)` | `NULL` | Alergias o restricciones del cliente (cambio de requerimiento del Hito #1). |
| `pedidos` | `actualizado_en` | `DATETIME` | `NULL`, `ON UPDATE CURRENT_TIMESTAMP` | Última modificación del pedido. |

Índices adicionales: `ix_pedidos_fecha (fecha)` y `ix_pedidos_filtro (modalidad, estado)` para el listado, el filtro y la paginación; `ix_pedidos_cola (prioridad, hora_retiro)` para la cola de cocina.

## 6. `pedido_detalle` (intermedia N:M)

| Tabla | Campo | Tipo | Restricciones | Descripción |
| :--- | :--- | :--- | :--- | :--- |
| `pedido_detalle` | `id_detalle` | `INT UNSIGNED` | `PK`, `AUTO_INCREMENT`, `NOT NULL` | Identificador de la línea. |
| `pedido_detalle` | `id_pedido` | `INT UNSIGNED` | `NOT NULL`, `FK → pedidos(id_pedido)` `ON DELETE CASCADE` `ON UPDATE CASCADE` | Pedido al que pertenece la línea. |
| `pedido_detalle` | `id_producto` | `INT UNSIGNED` | `NOT NULL`, `FK → productos(id_producto)` `ON DELETE RESTRICT` `ON UPDATE CASCADE` | Producto solicitado. |
| `pedido_detalle` | `cantidad` | `TINYINT UNSIGNED` | `NOT NULL`, `CHECK BETWEEN 1 AND 5` | **Regla de negocio:** unidades del producto en el pedido. |
| `pedido_detalle` | `precio_unitario` | `DECIMAL(5,2)` | `NOT NULL`, `CHECK > 0` | Precio cobrado al momento de la venta. |

Restricción adicional: `UNIQUE (id_pedido, id_producto)` — un producto aparece una sola vez por pedido (se suma la cantidad).

## 7. `auditoria`

| Tabla | Campo | Tipo | Restricciones | Descripción |
| :--- | :--- | :--- | :--- | :--- |
| `auditoria` | `id_auditoria` | `BIGINT UNSIGNED` | `PK`, `AUTO_INCREMENT`, `NOT NULL` | Identificador del registro de auditoría. |
| `auditoria` | `id_usuario` | `INT UNSIGNED` | `NULL`, `FK → usuarios(id_usuario)` `ON DELETE RESTRICT` `ON UPDATE CASCADE` | Quién hizo la acción (`NULL` en un login fallido con correo inexistente). |
| `auditoria` | `accion` | `VARCHAR(20)` | `NOT NULL`, `CHECK IN ('INSERTAR','ACTUALIZAR','ELIMINAR','INICIO_SESION','CIERRE_SESION','LOGIN_FALLIDO')` | Qué se hizo. |
| `auditoria` | `tabla_afectada` | `VARCHAR(30)` | `NOT NULL`, `CHECK IN` (nombres de las tablas del sistema) | Sobre qué tabla. |
| `auditoria` | `id_registro` | `INT UNSIGNED` | `NULL` | Identificador de la fila afectada. |
| `auditoria` | `detalle` | `VARCHAR(255)` | `NULL` | Descripción breve (sin contraseñas ni datos sensibles). |
| `auditoria` | `ip` | `VARCHAR(45)` | `NULL` | IP de origen (45 caracteres admiten IPv6). |
| `auditoria` | `fecha_hora` | `DATETIME` | `NOT NULL`, `DEFAULT CURRENT_TIMESTAMP` | Cuándo ocurrió. |

Índice adicional: `ix_auditoria_fecha (fecha_hora)`.

---

## Justificación de `ON DELETE` / `ON UPDATE`

| Llave foránea | `ON DELETE` | `ON UPDATE` | Motivo |
| :--- | :--- | :--- | :--- |
| `usuarios.id_rol → roles` | `RESTRICT` | `CASCADE` | Un rol en uso no puede desaparecer: dejaría usuarios sin permisos. |
| `productos.id_categoria → categorias` | `RESTRICT` | `CASCADE` | No se borra una categoría con productos; PHP muestra un mensaje claro. |
| `pedidos.id_usuario → usuarios` | `RESTRICT` | `CASCADE` | Se conserva el historial de pedidos; el cliente se desactiva (`activo = 0`). |
| `pedido_detalle.id_pedido → pedidos` | `CASCADE` | `CASCADE` | Las líneas no tienen sentido sin su pedido: se borran con él. |
| `pedido_detalle.id_producto → productos` | `RESTRICT` | `CASCADE` | Un producto ya vendido no se borra (se retira con `activo = 0`); PHP muestra "tiene pedidos relacionados". |
| `auditoria.id_usuario → usuarios` | `RESTRICT` | `CASCADE` | La traza de auditoría no se puede perder ni quedar sin autor. |

En todas se usa `ON UPDATE CASCADE` porque, si un identificador cambiara, las filas hijas deben seguir apuntando al mismo registro.

## Normalización (3FN)

* **1FN:** todos los campos son atómicos; los productos de un pedido no se guardan como lista dentro de `pedidos`, sino como filas en `pedido_detalle`.
* **2FN:** las tablas con PK simple no tienen dependencias parciales; en `pedido_detalle`, `cantidad` y `precio_unitario` dependen de la pareja completa (pedido, producto).
* **3FN:** no hay dependencias transitivas. El nombre del rol y de la categoría viven en sus catálogos; la cédula y el nombre del cliente no se repiten en `pedidos` (se obtienen con `JOIN usuarios`). `precio_unitario` no es redundante con `productos.precio`: guarda el precio histórico de la venta.

## Pruebas realizadas sobre el script

`schema.sql` y `usuario.sql` se ejecutaron sobre un servidor MariaDB 10.11 vacío (dos veces seguidas, para confirmar que el script se puede repetir). Con el usuario `cafetrack_app` se comprobó que:

* Se rechazan: hora de retiro `17:00`, modalidad `Delivery`, código `X-1`, cantidad `6`, cédula `123`.
* No se puede borrar un producto incluido en un pedido ni una categoría con productos (error 1451, que PHP debe traducir a un mensaje claro).
* Borrar un pedido elimina sus líneas de `pedido_detalle` (`CASCADE`).
* `DROP TABLE` y `CREATE TABLE` son denegados (error 1142): el usuario solo tiene privilegios mínimos.
