# Ejercicio 9

## Estructura y configuración final del proyecto

Los archivos del proyecto (`compose.yaml`, `conf/default.conf` y `public/`) se encuentran incluidos en esta misma carpeta (`ejercicio-09/`).

### Configuración final (`conf/default.conf`)

```nginx
server {
    listen 80;
    server_name localhost;

    root /usr/share/nginx/html;
    index index.html;

    add_header X-Autor "Karim" always;

    location = /contactar {
        return 301 /contacto.html;
    }

    location / {
        try_files $uri $uri/ =404;
    }
}
```

---

## 1. Tipos MIME con que se sirve cada archivo

Órdenes ejecutadas tras añadir `contacto.html` y `img/logo.png`:

```bash
curl -sI http://localhost:8080/ | grep -iE "^HTTP/|content-type:"
curl -sI http://localhost:8080/css/estilos.css | grep -iE "^HTTP/|content-type:"
curl -sI http://localhost:8080/contacto.html | grep -iE "^HTTP/|content-type:"
curl -sI http://localhost:8080/img/logo.png | grep -iE "^HTTP/|content-type:"
```

Salida obtenida:

![img.png](capturas/img.png)

Nginx deduce automáticamente la cabecera `Content-Type` consultando la extensión del archivo solicitado frente a su tabla interna `mime.types`.

---

## 2. Redirección permanente y cabecera personalizada

Tras añadir `return 301 /contacto.html;` y `add_header X-Autor "Karim" always;` y recargar Nginx:

```bash
docker compose exec web nginx -s reload
curl -I http://localhost:8080/contactar
```

Salida obtenida:

![img_1.png](capturas/img_1.png)

*(Nota: se incluye el parámetro `always` en `add_header` para que Nginx envíe la cabecera `X-Autor` también en respuestas de redirección `301` y errores `404`, ya que por defecto `add_header` solo actúa en códigos `200`, `201`, `204`, `206`, `301`, `302`, `303`, `304`, `307` y `308`).*

---

## 3. Error de sintaxis y comprobación con `nginx -t`

Al eliminar el punto y coma (`;`) al final de la directiva `index index.html` y ejecutar `nginx -t`:

```bash
docker compose exec web nginx -t
```

Salida obtenida:

![img_2.png](capturas/img_2.png)

**¿Qué ocurriría si se reiniciara el contenedor con esa configuración?**
El proceso principal del contenedor (`nginx -g 'daemon off;'`) leería el archivo de configuración al arrancar, fallaría en la validación sintáctica y **abortaría inmediatamente su ejecución** con un código de salida distinto de cero (`exit code 1`). Como resultado, el contenedor pasaría a estado `Exited (1)` (o entraría en un bucle de reinicios si tuviera `restart: always`) y el sitio web quedaría completamente caído e inaccesible hasta corregir el error.

---

## 4. Análisis del log de acceso de Nginx

Peticiones realizadas y últimas líneas del log:

```bash
curl -s -o /dev/null http://localhost:8080/
curl -s -o /dev/null http://localhost:8080/contacto.html
curl -s -o /dev/null http://localhost:8080/contactar
curl -s -o /dev/null http://localhost:8080/no-existe.html
docker compose logs --no-log-prefix web | tail -n 6
```

Salida obtenida:

![img_3.png](capturas/img_3.png)

**Desglose campo por campo de dos líneas del log (formato `combined`):**

1. **Línea de redirección (`301`):**
   `172.18.0.1 - - [10/Dec/2026:12:15:01 +0000] "GET /contactar HTTP/1.1" 301 169 "-" "curl/7.81.0" "-"`
   * `172.18.0.1` (`$remote_addr`): Dirección IP del cliente (la puerta de enlace de la red puente de Docker desde la que llega la petición del host).
   * `-` (`$remote_user`): Usuario autenticado mediante HTTP Basic (`-` indica que no hubo autenticación). * `[10/Dec/2026:12:15:01 +0000]` (`$time_local`): Fecha, hora exacta y zona horaria en que se procesó la petición.
   * `"GET /contactar HTTP/1.1"` (`$request`): Línea de petición original (método `GET`, URI `/contactar` y protocolo `HTTP/1.1`). * `301` (`$status`): Código de estado HTTP devuelto por Nginx (redirección permanente).
   * `169` (`$body_bytes_sent`): Tamaño en bytes del cuerpo de la respuesta enviado al cliente (sin contar las cabeceras). * `"-"` (`$http_referer`): Cabecera `Referer` que indica desde qué URL previa venía el usuario (`-` porque se pidió directamente con `curl`).
   * `"curl/7.81.0"` (`$http_user_agent`): Cabecera `User-Agent` que identifica al cliente que realizó la petición. * `"-"` (`$http_x_forwarded_for`): Cabecera `X-Forwarded-For` en caso de haber pasado por un proxy previo.

2. **Línea de recurso no encontrado (`404`):**
   `172.18.0.1 - - [10/Dec/2026:12:15:02 +0000] "GET /no-existe.html HTTP/1.1" 404 153 "-" "curl/7.81.0" "-"`
   * `172.18.0.1`: IP origen de la petición.
   * `-`: Sin usuario autenticado.
   * `[10/Dec/2026:12:15:02 +0000]`: Marca temporal de la solicitud.
   * `"GET /no-existe.html HTTP/1.1"`: Método `GET` solicitando el recurso `/no-existe.html` bajo `HTTP/1.1`.
   * `404`: Código de estado HTTP indicando que `try_files` no encontró el archivo y devolvió error *Not Found*.
   * `153`: Bytes enviados correspondientes a la página HTML de error 404 por defecto de Nginx.
   * `"-"`: Sin cabecera `Referer`.
   * `"curl/7.81.0"`: Agente de usuario (`curl`).
   * `"-"`: Sin cabecera `X-Forwarded-For`.