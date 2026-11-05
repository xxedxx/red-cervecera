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
