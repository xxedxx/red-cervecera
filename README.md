# Red Cervecera

Web de la cervecería independiente Red Cervecera: https://www.redcervecera.com/.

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

## Identidad de cervecería (2026-11-15)

La portada presenta primero la cervecería y sus productos: hero «Somos cervecería. Somos La Red», Quiénes somos, cervezas, Nuestros bares, carta, eventos privados/corporativos/cumpleaños, To Go / Shop, Maquila, reseñas y reservas. Se conserva el logo original, el hero de video en bucle, la marquesina de cervezas, las ocho reseñas y las reservas por sede.

`site/brewery.css` contiene la nueva capa visual: amarillo cálido con luz de neón, texto y controles con contraste, y diagramación adaptable. `ops/deploy.sh` publica esta hoja junto a los demás recursos. Las rutas `/tienda/` y la aplicación original conservan su implementación.

La foto del equipo procede de la publicación oficial de Instagram del 19 de mayo de 2025; el origen se documenta en `site/assets/media-sources.json`. Las fotos de elaboración/planta siguen pendientes del cliente; no se añaden capacidades, cifras o plazos de producción sin confirmar. La consulta de Maquila prepara un correo a `info@redcervecera.com` con nombre, marca, teléfono, estilo, volumen/formato y fecha. El usuario completa el envío en su aplicación de correo.

Verificación local en Chromium a 320, 390, 768, 1024, 1440, 1920 y 2560 px: sin desbordamiento horizontal, titulares contenidos, campos dentro del formulario; menú móvil y enlaces de sección operativos. Comprobadas solicitudes de evento privado a Barranco y corporativo a Miraflores capturando `window.open` localmente, sin enviar mensajes.

## Navegación de reseñas (2026-11-15)

El carrusel avanza cada tres segundos y sustituye la barra de desplazamiento por puntos clicables. Los puntos se ajustan a la cantidad de tarjetas visibles: seis posiciones en escritorio, siete en tablet y ocho en móvil. Se conservan las flechas, el deslizamiento táctil, la suspensión durante lectura/interacción y la preferencia de movimiento reducido. Verificados avance automático a los tres segundos, navegación por puntos, última reseña y vuelta al inicio, sin errores de ejecución.
