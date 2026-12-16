# Ejercicio 11

## Estructura y configuración del proyecto

Los archivos de configuración y el código de ambos sitios (`compose.yaml`, `conf/default.conf`, `public/tienda/` y `public/blog/`) se incluyen en esta carpeta (`ejercicio-11/`).

### Configuración de los Virtual Hosts (`conf/default.conf`)

```nginx
# 1. Virtual Host: tienda.local
server {
    listen 80;
    server_name tienda.local;

    root /usr/share/nginx/html/tienda;
    index index.php index.html;

    location /api/ {
        proxy_pass http://api:8080/;
        proxy_set_header Host $host;
        proxy_set_header X-Real-IP $remote_addr;
        proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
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

# 2. Virtual Host: blog.local
server {
    listen 80;
    server_name blog.local;

    root /usr/share/nginx/html/blog;
    index index.html;

    location / {
        try_files $uri $uri/ =404;
    }
}

# 3. Bloque por defecto para cualquier otro Host no reconocido
server {
    listen 80 default_server;
    server_name _;

    return 404 "Host no configurado en este servidor Nginx\n";
}
```

---

## 1. Comprobación de cada dominio con `curl --resolve`

Órdenes ejecutadas:

```bash
curl -s --noproxy '*' --resolve tienda.local:8080:127.0.0.1 [http://tienda.local:8080/](http://tienda.local:8080/)
curl -s --noproxy '*' --resolve tienda.local:8080:127.0.0.1 [http://tienda.local:8080/info.php](http://tienda.local:8080/info.php)
curl -s --noproxy '*' --resolve blog.local:8080:127.0.0.1 [http://blog.local:8080/](http://blog.local:8080/)
curl -i -s --noproxy '*' http://localhost:8080/
```

Salida obtenida:

![img.png](capturas/img.png)

---

## 2. ¿Cómo decide Nginx qué bloque `server` atiende cada petición? ¿Qué papel cumple `default_server`?

* **Selección del bloque `server`:** Aunque todas las peticiones llegan a la misma dirección IP y puerto (`127.0.0.1:8080` -> puerto `80` del contenedor), Nginx inspecciona el valor de la cabecera HTTP **`Host`** enviada por el cliente y lo compara con las directivas **`server_name`** de los bloques `server` que escuchan en ese puerto:
  1. Primero busca una coincidencia exacta (`tienda.local` o `blog.local`).
  2. Si no hay coincidencia exacta, evalúa comodines iniciales (`*.dominio.com`), comodines finales (`dominio.*`) y expresiones regulares (`~...`).
* **Papel de `default_server`:** Si la cabecera `Host` de la petición no coincide con ningún `server_name` definido (por ejemplo, al acceder directamente mediante la IP `127.0.0.1`, `localhost` o un dominio no configurado), Nginx dirige la petición al bloque marcado con el parámetro **`default_server`** (o, si ninguno lo especifica explícitamente, al primer bloque `server` declarado en la configuración para ese puerto). Definir un bloque `default_server` con `server_name _;` permite rechazar peticiones no deseadas con un código `404` o `444` en lugar de servir por error el contenido de `tienda.local`.