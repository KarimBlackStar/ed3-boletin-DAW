# Ejercicio 01

## 1. Ejecuta `curl -v http://localhost:8080/` y señala cada parte

Orden ejecutada:

![img.png](capturas/img.png)

![img_1.png](capturas/img_1.png)

Salida con las partes señaladas:

* **Línea de petición (`> GET / HTTP/1.1`):** Indica el método HTTP utilizado (`GET`), la ruta del recurso solicitado (`/`) y la versión del protocolo (`HTTP/1.1`).
* **Cabeceras de la petición (`> Host...`, `> User-Agent...`, `> Accept...`):** Envían metadatos del cliente al servidor (dominio destino, agente de usuario y tipos MIME aceptados).
* **Línea de estado (`< HTTP/1.1 200 OK`):** Indica la versión HTTP de la respuesta, el código numérico de resultado (`200`) y su mensaje descriptivo (`OK`).
* **Cabeceras de la respuesta (`< Server...`, `< Content-Type...`, etc.):** Metadatos enviados por el servidor sobre sí mismo, la fecha, el tipo de contenido, el tamaño en bytes y el control de caché.
* **Cuerpo de la respuesta (`<!DOCTYPE html>...`):** El contenido real del recurso solicitado, separado de las cabeceras por una línea en blanco (`\r\n`).


## 2. Petición manual con `printf` y `nc` (con y sin cabecera `Host`)

### Con cabecera `Host`

```bash
printf "GET / HTTP/1.1\r\nHost: localhost\r\nConnection: close\r\n\r\n" | nc localhost 8080
```

![img_2.png](capturas/img_2.png)

### Sin cabecera `Host`

![img_3.png](capturas/img_3.png)

**Explicación:**
Al omitir la cabecera `Host`, el servidor responde `400 Bad Request` porque la petición incumple la sintaxis obligatoria de **HTTP/1.1**. Esta cabecera es imprescindible porque permite el **Virtual Hosting basado en nombres**: un mismo servidor web con una única dirección IP y puerto puede alojar múltiples sitios web distintos, y necesita leer la cabecera `Host` para saber a qué dominio concreto va dirigida la petición.

* **Línea de petición (`> GET / HTTP/1.1`):** Indica el método HTTP utilizado (`GET`), la ruta del recurso solicitado (`/`) y la versión del protocolo (`HTTP/1.1`).
* **Cabeceras de la petición (`> Host...`, `> User-Agent...`, `> Accept...`):** Envían metadatos del cliente al servidor (dominio destino, agente de usuario y tipos MIME aceptados).
* **Línea de estado (`< HTTP/1.1 200 OK`):** Indica la versión HTTP de la respuesta, el código numérico de resultado (`200`) y su mensaje descriptivo (`OK`).
* **Cabeceras de la respuesta (`< Server...`, `< Content-Type...`, etc.):** Metadatos enviados por el servidor sobre sí mismo, la fecha, el tipo de contenido, el tamaño en bytes y el control de caché.
* **Cuerpo de la respuesta (`<!DOCTYPE html>...`):** El contenido real del recurso solicitado, separado de las cabeceras por una línea en blanco (`\r\n`).

**Explicación:**
Al omitir la cabecera `Host`, el servidor responde `400 Bad Request` porque la petición incumple la sintaxis obligatoria de **HTTP/1.1**. Esta cabecera es imprescindible porque permite el **Virtual Hosting basado en nombres**: un mismo servidor web con una única dirección IP y puerto puede alojar múltiples sitios web distintos, y necesita leer la cabecera `Host` para saber a qué dominio concreto va dirigida la petición.

## 3. Comparación entre `curl -I` y `curl -i`

* **¿Qué método usa cada una?**
  * `curl -I` envía una petición utilizando el método `HEAD`.
  * `curl -i` envía una petición utilizando el método `GET`.
* **¿Qué diferencia hay en la respuesta?**
  * `curl -I` devuelve **únicamente la línea de estado y las cabeceras de respuesta**, sin descargar el cuerpo del recurso (útil para comprobar disponibilidad, tamaño o caché sin consumir ancho de banda).
  * `curl -i` devuelve las cabeceras de respuesta seguidas del **cuerpo completo** del recurso (el documento HTML).

![img_4.png](capturas/img_4.png)

![img_5.png](capturas/img_5.png)

## 4. Anatomía de la URL

Para la URL `https://tienda.ejemplo.com/buscar?q=libro%20antiguo&pag=2#resultados`:

* **Esquema (protocolo):** `https`
* **Autoridad (host / dominio):** `tienda.ejemplo.com`
* **Puerto que se usará:** `443` (puerto estándar por defecto asignado al protocolo HTTPS cuando no se indica un puerto explícito en la URL).
* **Ruta (path):** `/buscar`
* **Parámetros de consulta (query string):** `?q=libro%20antiguo&pag=2` (formada por dos pares clave-valor: `q` con valor `libro antiguo` codificado en URL y `pag` con valor `2`).
* **Fragmento (anchor):** `#resultados`
* **¿Qué parte no llega al servidor?** El **fragmento (`#resultados`)**. El navegador nunca lo incluye en la petición HTTP; lo conserva en local para desplazar la página hasta el elemento HTML cuyo identificador sea `resultados` una vez recibida la respuesta.
