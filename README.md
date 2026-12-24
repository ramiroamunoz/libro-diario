# Libro diario

Registro personal de ingresos y gastos. PHP 7.4 o superior y MySQL/MariaDB. No necesita Terminal.

## Qué hace

- Registra gastos, ingresos y traspasos entre cuentas, con el saldo calculado a partir de los movimientos.
- Maneja por separado cuentas en bolivianos y en dólares: bancos, billeteras móviles, efectivo y tarjetas.
- Separa los movimientos por ámbito (hogar, trabajo, negocio) y por categoría, todo editable.
- Lleva presupuestos mensuales, pagos fijos y cuentas por cobrar y por pagar.
- Exporta a CSV y descarga respaldos.

Es para una sola persona por instalación. La interfaz está en español.

## Instalación en un hosting con cPanel

Si descargas el .zip desde GitHub, los archivos vienen dentro de una carpeta. Mueve su contenido a la carpeta del dominio, incluidos los archivos ocultos `.htaccess`, que protegen la configuración. Se necesita Apache o LiteSpeed; en otros servidores hay que bloquear a mano el acceso a la carpeta `app/`.


1. En cPanel, «Dominios», crea un subdominio (por ejemplo, `cuentas.tudominio.org`) y espera a que tenga certificado SSL.
2. En «Bases de datos MySQL», crea una base y un usuario, y asígnale el usuario con TODOS LOS PRIVILEGIOS. Anota los nombres completos, con el prefijo de tu cuenta.
3. En el Administrador de archivos, activa «Mostrar archivos ocultos», entra a la carpeta del subdominio, sube el .zip y extráelo ahí.
4. Borra el .zip y abre el subdominio en el navegador. Aparecerá el instalador.
5. Al terminar, escribe en Cuentas el saldo inicial de cada cuenta.

En el teléfono, abre la dirección y elige «Agregar a pantalla de inicio».

## Actualizar una versión anterior

1. En Ajustes, descarga un respaldo.
2. Sube el .zip a la misma carpeta y extráelo, aceptando reemplazar los archivos. No borres `app/config.php`.
3. Borra el .zip y abre la aplicación. La base de datos se actualiza sola y tus movimientos se conservan.

## Si olvidas la contraseña

Con el Administrador de archivos, crea `restablecer.txt` junto a `index.php` y escribe dentro un código tuyo de 8 o más caracteres. Abre la página de entrada, escribe ese código y tu contraseña nueva. El archivo se borra solo.

## Respaldo

Ajustes, «Descargar respaldo». Para restaurar, importa el archivo .sql en phpMyAdmin sobre la base de esta aplicación ya instalada; reemplaza todos los datos.

## GitHub

No subas `app/config.php` (contiene la contraseña de la base) ni los respaldos. El archivo `.gitignore` los excluye si usas Git, pero no si subes archivos desde la página web de GitHub.

## Licencia

Código bajo licencia [MIT](LICENSE). La tipografía Archivo se distribuye bajo la [SIL Open Font License](estatico/archivo-OFL.txt). El software se ofrece sin garantía.
