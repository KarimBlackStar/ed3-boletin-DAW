# Ejercicio 10

# Ejercicio 10: Nginx como proxy inverso y ejecución de PHP

## Arquitectura y archivos del proyecto

Los archivos del proyecto (`compose.yaml`, `conf/default.conf` y `public/`) se incluyen en esta carpeta (`ejercicio-10/`). El despliegue consta de tres servicios conectados dentro de la red privada de Docker Compose:
* **`web` (`nginx:stable-alpine`):** Único contenedor con puerto publicado en el equipo anfitrión (`127.0.0.1:8080:80`). Sirve los archivos estáticos, delega la ejecución de scripts PHP a `php-fpm` y actúa como proxy inverso hacia `api`.
* **`php` (`php:8.3-fpm-alpine`):** Intérprete PHP-FPM que procesa los archivos `.php` recibidos desde Nginx mediante FastCGI en el puerto interno `9000`.
* **`api` (`mccutchen/go-httpbin`):** Servicio HTTP interno que recibe las peticiones redirigidas desde la ruta `/api/`.

### Configuración de Nginx (`conf/default.conf`)

```nginx
server {
    listen 80;
    server_name localhost;

    root /usr/share/nginx/html;
    index index.php index.html;

    location /api/ {
        proxy_pass http://api:8080/;
        proxy_set_header Host $host;
        proxy_set_header X-Real-IP $remote_addr;
        proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
        proxy_set_header X-Forwarded-Proto $scheme;
    }

    location ~ \.php$ {
        try_files $uri =404;
        include fastcgi_params;
        fastcgi_pass php:9000;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
    }

    location / {
        try_files $uri $uri/ =404;
    }
}
```

---

## 1. Comprobación de contenido estático, PHP y proxy inverso

Órdenes ejecutadas:

```bash
docker compose up -d
curl -sI --noproxy '*' http://localhost:8080/ | grep -iE "^HTTP/|content-type:"
curl -s --noproxy '*' http://localhost:8080/info.php
curl -s --noproxy '*' http://localhost:8080/api/headers
docker compose ps
```

Salida obtenida:

![img_1.png](capturas/img_1.png)

---

## 2. ¿Por qué ni `php` ni `api` son accesibles directamente desde el exterior? ¿Qué cabeceras recibe `api` para conocer la IP real del cliente?

* **Aislamiento de los contenedores `php` y `api`:**
  1. En `compose.yaml`, únicamente el servicio `web` incluye la directiva `ports` (`127.0.0.1:8080:80`). Ni `php` ni `api` publican puertos en las interfaces de red del anfitrión.
  2. Ambos servicios residen únicamente dentro de la red virtual interna creada por Docker Compose (`ud3-proxy_default`), por lo que solo pueden ser resueltos y alcanzados por nombre de contenedor (`php:9000` y `api:8080`) desde otro contenedor conectado a esa misma red (en este caso, `web`).
  3. Además, `php-fpm` utiliza el protocolo binario **FastCGI** en lugar de HTTP, por lo que un navegador externo tampoco podría comunicarse directamente con él sin un servidor web intermediario.
* **Cabeceras recibidas por `api` para identificar al cliente original:**
  Al actuar como proxy inverso, la conexión TCP que recibe `api` proviene de la IP interna del contenedor Nginx (`web`). Para conservar los datos del cliente original, Nginx añade las siguientes cabeceras HTTP mediante `proxy_set_header`:
  * **`X-Real-IP`:** Contiene la dirección IP directa del cliente que conectó con Nginx (`$remote_addr`). * **`X-Forwarded-For`:** Contiene la lista de direcciones IP por las que ha pasado la petición (`$proxy_add_x_forwarded_for`), permitiendo al servicio backend conocer la IP de origen real aunque existan proxies intermedios.

