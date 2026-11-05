# Red Cervecera

Landing de reservas para https://www.redcervecera.com/.

`site/` contiene únicamente el sitio público (HTML/CSS/JS y medios). La tienda Laravel existente continúa en el servidor; no se almacenan su código, secretos, clientes ni base de datos en este repositorio.

## Publicación en cPanel

El checkout vive fuera de `public_html`, en `/home/redcervecera/repositories/red-cervecera`.

- `ops/deploy.sh` publica los archivos de la landing sin eliminar los archivos existentes de la tienda.
- `.cpanel.yml` permite desplegar desde Git Version Control de cPanel.
- `ops/sync.sh` consulta `origin/main` y publica solo cuando hay un commit nuevo. El cron del servidor ejecuta este archivo cada cinco minutos.
- `/tienda` carga el controlador PHP original; los recursos antiguos siguen presentes.
- La web anterior se conserva en un archivo comprimido bajo `public_html/old`, con acceso HTTP denegado. El respaldo incluye aplicación, archivos públicos, configuración y base de datos. No se copia a GitHub.

Para actualizar: editar `site/`, comprobarlo localmente, hacer commit y push a `main`. El servidor recupera y publica el nuevo commit.

## Respaldo y reversión

La migración del 4 de noviembre de 2026 conserva:

- `public_html/old/web-original-20261104-completa.tar.gz`: archivos públicos, aplicación Laravel, dependencias, almacenamiento y configuración original.
- `public_html/old/database-20261104.sql.gz`: exportación de la base de datos.
- `public_html/old/SHA256SUMS`: comprobación de integridad.

El archivo comprimido fue leído íntegramente y la exportación SQL comprimida se validó antes de publicar. `/old` tiene permisos 700, archivos 600 y una regla `Require all denied`; no está disponible para descarga pública. Los archivos originales de la aplicación permanecen en su ubicación.

Para volver temporalmente a la portada original, detener el cron de sincronización y mover el nuevo `public_html/index.html` a una carpeta privada. El `index.php` y la aplicación original continúan presentes. No se requiere importar la base de datos para esta reversión porque sigue siendo la misma base.

## Verificación de la migración

Dominio publicado: https://www.redcervecera.com/ . Tienda original operativa en https://www.redcervecera.com/tienda/ y catálogo probado en `/tienda/cervezas`, con sus hojas de estilo, imágenes y productos. La portada tiene los videos, ocho reseñas y la marquesina. La aplicación PHP original y su base de datos permanecen en el hosting; no se borraron. Las rutas del respaldo devolvieron la página de acceso no disponible y no descargaron archivos.

El cron de cPanel ejecuta `ops/sync.sh` cada cinco minutos. La actualización se hace desde `origin/main` por fast-forward y publica el índice al final. No hay tokens ni claves de acceso de GitHub guardados en el hosting: el repositorio contiene solo código y medios públicos.

## Reservas por sede (2026-11-05)

El formulario prepara el mensaje de WhatsApp para el local seleccionado: Barranco `+51 946 221 482`; Miraflores `+51 970 738 207`. Tanto el selector como los botones de cada sede actualizan el destino. Cambiar de sede oculta cualquier enlace de solicitud anterior para evitar continuar con un destinatario desactualizado. El botón indica «Reservemos por Whatsapp» y muestra el icono de WhatsApp.
