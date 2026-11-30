# Respaldo y restauración de la base de datos — CafeTrack (Hito #3)

**Responsable:** Omar Mojica (`omar/Calidad`) · **Fecha de la prueba:** 29/11/2026
**Motor:** MariaDB 10.11 incluido en XAMPP (el cliente `mysql` y `mysqldump` están en `C:\xampp\mysql\bin`).

Este documento contiene los comandos **exactos** para exportar la base `cafetrack_db` con `mysqldump` y para restaurarla con el cliente `mysql`, más la evidencia de una restauración exitosa.

---

## 1. Antes de empezar

* Abrir una terminal (CMD o PowerShell) en `C:\xampp\mysql\bin`, o agregar esa carpeta al `PATH`.
* El respaldo se hace con **root** (o un usuario con `SELECT`, `SHOW VIEW`, `TRIGGER`, `LOCK TABLES` y `EVENT`). El usuario de la aplicación `cafetrack_app` **no** sirve para respaldar porque solo tiene `SELECT, INSERT, UPDATE, DELETE, EXECUTE` (principio de mínimo privilegio, ver `sql/usuario.sql`).
* `-p` sin valor hace que la contraseña se pida por teclado, así no queda escrita en el historial de la terminal.
* Los archivos de respaldo **no se suben a GitHub**: contienen correos y hashes de contraseñas. Se guardan fuera del repositorio o en la carpeta `respaldos/`, que está en `.gitignore`.

## 2. Exportar (respaldo) con `mysqldump`

```bash
mysqldump -u root -p --databases cafetrack_db --routines --triggers --single-transaction --default-character-set=utf8mb4 --result-file=respaldo_cafetrack_20261129.sql
```

| Opción | Para qué sirve |
| --- | --- |
| `--databases cafetrack_db` | Incluye `CREATE DATABASE` y `USE`, así el archivo se restaura aunque la base ya no exista. |
| `--routines` | Incluye los procedimientos almacenados `sp_registrar_pedido` y `sp_resumen_ventas`. Sin esta opción **no** se respaldan. |
| `--triggers` | Incluye los triggers. Hoy no hay ninguno, pero queda listo por si se agregan. |
| `--single-transaction` | Respaldo consistente de tablas InnoDB sin bloquear la aplicación mientras se exporta. |
| `--default-character-set=utf8mb4` | Conserva tildes, ñ y apóstrofes (`María José O'Neill`, `Raúl Zambrano-Ñúñez`). |
| `--result-file=...` | Escribe el archivo directamente, sin pasar por la redirección `>` de PowerShell, que puede cambiar la codificación a UTF-16. |

Nombre recomendado: `respaldo_cafetrack_AAAAMMDD.sql` (un archivo por día).

### Respaldo con fecha automática (CMD de Windows)

```bat
cd C:\xampp\mysql\bin
mysqldump -u root -p --databases cafetrack_db --routines --triggers --single-transaction --default-character-set=utf8mb4 --result-file=C:\respaldos\respaldo_cafetrack_%date:~-4%%date:~3,2%%date:~0,2%.sql
```

> `%date%` depende del formato regional de Windows. Con el formato `dd/mm/aaaa` genera `respaldo_cafetrack_20261129.sql`.

## 3. Restaurar con el cliente `mysql`

### 3.1 Restauración completa (la base se perdió o se dañó)

```bash
mysql -u root -p --default-character-set=utf8mb4 < respaldo_cafetrack_20261129.sql
```

En PowerShell, `<` no funciona. Use una de estas dos formas:

```powershell
cmd /c "mysql -u root -p --default-character-set=utf8mb4 < respaldo_cafetrack_20261129.sql"
# o, dentro del cliente mysql:
mysql -u root -p --default-character-set=utf8mb4
MariaDB [(none)]> SOURCE C:/respaldos/respaldo_cafetrack_20261129.sql;
```

### 3.2 Servidor nuevo (otra computadora)

El respaldo trae la base, las tablas, los datos y los procedimientos, pero **no** trae los usuarios de MySQL. En un servidor nuevo, el orden es:

```bash
mysql -u root -p --default-character-set=utf8mb4 < respaldo_cafetrack_20261129.sql
mysql -u root -p < sql/usuario.sql      # crea cafetrack_app y sus permisos
```

Después se copia `config/config.example.php` a `config/config.php` y se escribe la contraseña real.

> **Nota de compatibilidad:** MariaDB 10.11.16 escribe en la primera línea del respaldo `/*M!999999\- enable the sandbox mode */`. El cliente `mysql` de MariaDB la entiende. Un cliente de **MySQL 8 de Oracle** marca error en esa línea; en ese caso, borre la primera línea del archivo antes de restaurar.

## 4. Verificación después de restaurar

```sql
-- 1. Mismo número de filas que antes del respaldo
SELECT (SELECT COUNT(*) FROM roles) roles, (SELECT COUNT(*) FROM usuarios) usuarios,
       (SELECT COUNT(*) FROM categorias) categorias, (SELECT COUNT(*) FROM productos) productos,
       (SELECT COUNT(*) FROM pedidos) pedidos, (SELECT COUNT(*) FROM pedido_detalle) detalle,
       (SELECT COUNT(*) FROM auditoria) auditoria;

-- 2. Caracteres especiales intactos
SELECT nombre FROM usuarios WHERE id_usuario IN (4, 5, 6);

-- 3. Procedimientos restaurados
SELECT ROUTINE_NAME FROM information_schema.ROUTINES WHERE ROUTINE_SCHEMA = 'cafetrack_db';

-- 4. El usuario de la aplicación puede ejecutarlos (permiso EXECUTE)
CALL sp_resumen_ventas('2026-11-01', '2026-11-30');   -- conectado como cafetrack_app
```

Por último, se inicia sesión en la aplicación como `admin@cafetrack.test` y se abre el **Panel Cocina**: el pedido urgente PED-3103 debe aparecer primero.

## 5. Evidencia de una restauración exitosa (29/11/2026)

La prueba se hizo en una instancia local de MariaDB 10.11.16 de XAMPP instalada desde cero con `schema.sql`, `seed.sql`, `procedimientos.sql` y `usuario.sql`. Como esa instancia usaba el puerto 3399, los comandos reales llevaron además `-h 127.0.0.1 -P 3399`; todas las demás opciones son las de este documento. Pasos:

1. Respaldo con `mysqldump`: archivo de 18 605 bytes, 8 sentencias `INSERT INTO` y los 2 procedimientos.
2. Conteo **antes**: 3 roles, 7 usuarios, 5 categorías, 8 productos, 5 pedidos, 6 líneas de detalle y 0 filas en auditoría.
3. **Pérdida simulada** con `DROP DATABASE cafetrack_db;`. Después, `SHOW DATABASES LIKE 'cafetrack%'` no devuelve nada.
4. Restauración con `mysql ... < respaldo_cafetrack_20261129.sql`, sin errores.
5. Conteo **después**: idéntico al de antes.
6. Nombres con caracteres especiales intactos: `María José O'Neill`, `Raúl Zambrano-Ñúñez`, `<u>Café</u> Express S.A.`.
7. Procedimientos `sp_registrar_pedido` y `sp_resumen_ventas` restaurados; `cafetrack_app` ejecuta `CALL sp_resumen_ventas(...)` con su permiso `EXECUTE`.
8. La cola de cocina conserva el orden del cambio de requerimiento: PED-3103 (urgente, 13:30) va antes que PED-3102 (normal, 11:45).
9. Desde la aplicación, el inicio de sesión del administrador funciona y el Panel Cocina muestra **URGENTE PED-3103** primero.

![Salida de la terminal durante el respaldo y la restauración](evidencias/respaldo_restauracion.png)

## 6. Recomendaciones

* Respaldar al menos una vez al día y antes de cada cambio de estructura (por ejemplo, antes de ejecutar `sql/cambio_requerimiento.sql`).
* Conservar los últimos 7 respaldos diarios y uno por semana durante el semestre.
* Probar la restauración en una base de prueba cada cierto tiempo. Un respaldo que nunca se restauró no está comprobado.
* No guardar contraseñas en archivos `.bat`. Si se automatiza, usar un archivo de opciones (`my.ini` con sección `[mysqldump]`) con permisos solo para el administrador.
