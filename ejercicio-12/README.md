# Ejercicio 12

## Estructura y configuración del proyecto

Los archivos de configuración (`compose.yaml`, `conf/default.conf` y `public/`) se incluyen en esta carpeta (`ejercicio-12/`). Por seguridad, el archivo de clave privada (`certs/server.key`) no se incluye en el repositorio; se genera localmente antes de levantar los contenedores mediante OpenSSL.

### Generación del certificado autofirmado

```bash
mkdir -p certs
openssl req -x509 -nodes -days 365 -newkey rsa:2048 \
  -keyout certs/server.key \
  -out certs/server.crt \
  -subj "/C=ES/ST=Galicia/L=Ourense/O=DAW/CN=tienda.local" \
  -addext "subjectAltName=DNS:tienda.local,DNS:blog.local,IP:127.0.0.1"
```

### Configuración de `compose.yaml`

```yaml
services:
  web:
    image: nginx:stable-alpine
    ports:
      - "127.0.0.1:8080:80"
      - "127.0.0.1:8443:443"
    volumes:
      - ./public:/usr/share/nginx/html:ro
      - ./conf:/etc/nginx/conf.d:ro
      - ./certs:/etc/nginx/certs:ro
    depends_on:
      - php
      - api

  php:
    image: php:8.3-fpm-alpine
    volumes:
      - ./public:/usr/share/nginx/html:ro

  api:
    image: mccutchen/go-httpbin
```

### Configuración de Nginx (`conf/default.conf`)

```nginx
# 1. Redirección HTTP (80) -> HTTPS (8443)
server {
    listen 80;
    server_name tienda.local;

    return 301 https://$host:8443$request_uri;
}

# 2. Servidor HTTPS (443) para tienda.local
server {
    listen 443 ssl;
    server_name tienda.local;

    ssl_certificate     /etc/nginx/certs/server.crt;
    ssl_certificate_key /etc/nginx/certs/server.key;
    ssl_protocols       TLSv1.2 TLSv1.3;

    root /usr/share/nginx/html/tienda;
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

## 1. Comprobación de la redirección HTTP → HTTPS y del certificado TLS

Órdenes ejecutadas:

```bash
curl -I -s --noproxy '*' --resolve tienda.local:8080:127.0.0.1 [http://tienda.local:8080/](http://tienda.local:8080/)
curl -I --noproxy '*' --resolve tienda.local:8443:127.0.0.1 [https://tienda.local:8443/](https://tienda.local:8443/)
curl -k -v -s -o /dev/null --noproxy '*' --resolve tienda.local:8443:127.0.0.1 [https://tienda.local:8443/](https://tienda.local:8443/) 2>&1 | grep -E "SSL connection|Server certificate|subject:|issuer:|expire date:|HTTP/1.1"
curl -k -s --noproxy '*' --resolve tienda.local:8443:127.0.0.1 [https://tienda.local:8443/info.php](https://tienda.local:8443/info.php)
curl -k -s --noproxy '*' --resolve tienda.local:8443:127.0.0.1 [https://tienda.local:8443/api/headers](https://tienda.local:8443/api/headers)
```

Salida obtenida:

![img.png](capturas/img.png)

---

## 2. Cuestiones sobre HTTPS, certificados autofirmados y terminación TLS

* **¿Por qué `curl` rechaza el certificado sin `-k` (y el navegador muestra una advertencia de seguridad)?**
  Porque se trata de un **certificado autofirmado** emitido por nosotros mismos (`issuer` coincide con `subject`), y no está firmado por ninguna **Autoridad de Certificación (CA)** pública incluida en el almacén de certificados raíz de confianza del sistema operativo o del navegador. Aunque la conexión sí viaja cifrada mediante TLS, el cliente no puede verificar criptográficamente la identidad real del servidor frente a una tercera entidad de confianza, por lo que bloquea la conexión salvo que se indique explícitamente que se confíe en él (opción `-k` / `--insecure` en `curl` o añadiendo una excepción en el navegador).
* **¿Qué diferencia hay entre HTTP y HTTPS en cuanto a confidencialidad e integridad?**
  * **Confidencialidad:** En HTTP los datos viajan en texto plano, por lo que cualquier intermediario en la red puede leer contraseñas, cookies de sesión o formularios; HTTPS cifra todo el flujo mediante TLS (transportando el tráfico HTTP dentro de un túnel cifrado), impidiendo su lectura por terceros.
  * **Integridad:** En HTTP un atacante *Man-in-the-Middle* podría modificar el contenido de la respuesta en tránsito (inyectar scripts maliciosos o alterar enlaces); HTTPS incorpora códigos de autenticación de mensajes (MAC/AEAD) en cada registro TLS que garantizan que los datos no han sido alterados ni manipulados durante el transporte.
* **¿Qué papel cumple `X-Forwarded-Proto: https` en el proxy inverso (terminación TLS)?**
  Nginx realiza la **terminación TLS** (descifra la petición HTTPS del cliente) y se comunica en HTTP plano dentro de la red privada con los contenedores backend (`api` o `php`). Sin esta cabecera, el backend creería que el usuario accedió por HTTP inseguro y podría generar enlaces absolutos con `http://` o entrar en bucles infinitos de redirección intentando forzar HTTPS. Con `proxy_set_header X-Forwarded-Proto $scheme;`, Nginx informa al backend de que el protocolo original utilizado por el cliente externo fue `https`.