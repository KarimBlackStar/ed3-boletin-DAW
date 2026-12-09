# Ejercicio 01

## 1. Ejecuta `curl -v http://localhost:8080/` y señala cada parte

Orden ejecutada:

![img.png](img.png)

![img_1.png](img_1.png)

Salida con las partes señaladas:

* **Línea de petición (`> GET / HTTP/1.1`):** Indica el método HTTP utilizado (`GET`), la ruta del recurso solicitado (`/`) y la versión del protocolo (`HTTP/1.1`).
* **Cabeceras de la petición (`> Host...`, `> User-Agent...`, `> Accept...`):** Envían metadatos del cliente al servidor (dominio destino, agente de usuario y tipos MIME aceptados).
* **Línea de estado (`< HTTP/1.1 200 OK`):** Indica la versión HTTP de la respuesta, el código numérico de resultado (`200`) y su mensaje descriptivo (`OK`).
* **Cabeceras de la respuesta (`< Server...`, `< Content-Type...`, etc.):** Metadatos enviados por el servidor sobre sí mismo, la fecha, el tipo de contenido, el tamaño en bytes y el control de caché.
* **Cuerpo de la respuesta (`<!DOCTYPE html>...`):** El contenido real del recurso solicitado, separado de las cabeceras por una línea en blanco (`\r\n`).

---

## 2. Petición manual con `printf` y `nc` (con y sin cabecera `Host`)

### Con cabecera `Host`

```bash
printf "GET / HTTP/1.1\r\nHost: localhost\r\nConnection: close\r\n\r\n" | nc localhost 8080
```

![img_2.png](img_2.png)

### Sin cabecera `Host`

![img_3.png](img_3.png)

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

![img_4.png](img_4.png)

![img_5.png](img_5.png)

## 4. Anatomía de la URL

Para la URL `https://tienda.ejemplo.com/buscar?q=libro%20antiguo&pag=2#resultados`:

* **Esquema (protocolo):** `https`
* **Autoridad (host / dominio):** `tienda.ejemplo.com`
* **Puerto que se usará:** `443` (puerto estándar por defecto asignado al protocolo HTTPS cuando no se indica un puerto explícito en la URL).
* **Ruta (path):** `/buscar`
* **Parámetros de consulta (query string):** `?q=libro%20antiguo&pag=2` (formada por dos pares clave-valor: `q` con valor `libro antiguo` codificado en URL y `pag` con valor `2`).
* **Fragmento (anchor):** `#resultados`
* **¿Qué parte no llega al servidor?** El **fragmento (`#resultados`)**. El navegador nunca lo incluye en la petición HTTP; lo conserva en local para desplazar la página hasta el elemento HTML cuyo identificador sea `resultados` una vez recibida la respuesta.

---

# Ejercicio 2: Catálogo de códigos de estado

## Tabla de códigos de estado provocados

| Código | Orden que lo provoca | ¿Quién lo genera, Nginx o httpbin? | Qué significa en esta situación |
| :--- | :--- | :--- | :--- |
| **200** | `curl -i http://localhost:8080/` | Nginx | La petición `GET` ha tenido éxito y Nginx entrega el recurso solicitado (`index.html`). |
| **301** | `curl -i "http://localhost:8081/redirect-to?url=/get&status_code=301"` | httpbin | El recurso se ha movido permanentemente a la nueva URL indicada en la cabecera `Location`. |
| **304** | `curl -i -H "If-None-Match: $ETAG" http://localhost:8080/` | Nginx | El recurso no ha sido modificado desde la versión cacheada por el cliente (coincide su `ETag`), por lo que no se reenvía el cuerpo. |
| **401** | `curl -i http://localhost:8081/basic-auth/alumno/secreto` | httpbin | El recurso requiere autenticación HTTP Basic (`WWW-Authenticate`) y el cliente no ha proporcionado credenciales válidas. |
| **403** | `curl -i http://localhost:8080/privado/` | Nginx | El directorio existe, pero el servidor prohíbe acceder a él porque no contiene ningún archivo índice (`index.html`) y el listado de directorios (`autoindex`) está desactivado. |
| **404** | `curl -i http://localhost:8080/no-existe` | Nginx | El servidor no encuentra ningún archivo o ruta que coincida con la URI solicitada. |
| **405** | `curl -i -X POST http://localhost:8080/` | Nginx | El método HTTP utilizado (`POST`) no está permitido sobre un archivo estático en Nginx. |

## Respuestas a las preguntas

### 1. ¿Qué diferencia hay entre un 401 y un 403?

* **401 (Unauthorized):** Significa **falta de autenticación**. El servidor desconoce la identidad del cliente o las credenciales enviadas son incorrectas/ausentes. Si el cliente vuelve a enviar la petición autenticándose correctamente, podrá acceder al recurso.
* **403 (Forbidden):** Significa **falta de autorización (permisos)**. El servidor entiende la petición (e incluso puede haber identificado al usuario), pero deniega el acceso de forma explícita por políticas de seguridad o permisos del sistema. Volver a intentarlo con credenciales no cambiará el resultado.

### 2. ¿Por qué el navegador sigue una redirección 301 automáticamente y `curl` no? ¿Qué cabecera usa para saber adónde ir?

* El **navegador web** está orientado a la navegación de usuarios finales y automatiza el salto entre URLs para evitar que la persona tenga que hacer clic manualmente ante cada redirección. Por el contrario, **`curl`** es una herramienta de línea de comandos pensada para depuración y diagnóstico, por lo que muestra la respuesta HTTP exacta de cada petición individual tal cual la devuelve el servidor (salvo que se le indique explícitamente que siga redirecciones con la opción `-L` / `--location`).
* Para saber a qué dirección deben ir, ambos leen el valor de la cabecera **`Location`** incluida en la respuesta del servidor (por ejemplo, `Location: /get`).

### 3. ¿Qué ventaja tiene el 304 para el servidor y para el usuario?

* **Para el servidor:** Ahorra ancho de banda, ciclos de CPU y operaciones de lectura en disco, ya que únicamente responde con unas pocas líneas de cabeceras de validación sin tener que transferir el cuerpo completo del archivo.
* **Para el usuario:** Acelera notablemente la carga de la página y reduce el consumo de datos, puesto que el navegador recupera el recurso directamente desde su caché local sin esperar a descargarlo de nuevo por la red.
* 
---

![img_6.png](img_6.png)

## Tabla comparativa

| Métrica | Administración (`www.xunta.gal`) | Periódico (`www.lavozdegalicia.es`) | Tienda online (`www.pccomponentes.com`) |
| :--- | :--- | :--- | :--- |
| **1. Versión de HTTP** | `HTTP/1.1` | `HTTP/2` (`h2`) | `HTTP/2` (`h2`) |
| **2. Servidor o CDN** | `Apache` | No expuesta (`Server` oculta) | `cloudflare` (`cf-ray: ...-BCN`) |
| **3. Peticiones / Tamaño (sin caché)** | `190 requests / 7,1 MB transferidos` | `206 requests / 687 kB transferidos` | `261 requests / 2,5 MB transferidos` |
| **3. Peticiones / Tamaño (con caché)** | `206 requests / 91,9 kB transferidos` | `1148 requests / 2,1 MB transferidos` | `262 requests / 143 kB transferidos` |
| **4. `Strict-Transport-Security` (HSTS)** | No presente en la cabecera directa | No presente en la cabecera directa | No presente (bloqueo WAF 403 en `curl`) |
| **4. `Content-Security-Policy` (CSP)** | No presente | Sí (`default-src https: data: ...`) | Sí (`default-src 'none'; ...`) |
| **5. Autoridad emisora (certificado)** | `GlobalSign RSA OV SSL CA 2018` | `Sectigo Public Server Authentication CA DV R36` | `Google Trust Services (WE1)` |
| **5. Fecha de caducidad (certificado)** | `Jan 1 10:26:31 2027 GMT` | `Apr 11 23:59:59 2027 GMT` | `Feb 9 09:46:20 2027 GMT` |
- Sin caché:

XUNTA

![img_10.png](img_10.png)

LA VOZ DE GALICIA

![img_9.png](img_9.png)

PC COMPONENTES

![img_13.png](img_13.png)


- Con caché:

XUNTA

![img_7.png](img_7.png)

LA VOZ DE GALICIA

![img_11.png](img_11.png)

PC COMPONENTES

![img_12.png](img_12.png)

## Conclusión

Los sitios comerciales y de alto tráfico (el periódico y la tienda online) utilizan **HTTP/2** para multiplexar decenas de peticiones simultáneas y reducir la latencia de carga, mientras que el portal institucional (`www.xunta.gal`) responde sobre **HTTP/1.1** con servidor Apache. En el caso de `www.pccomponentes.com`, el tráfico pasa a través de la CDN y WAF de **Cloudflare** (nodo de Barcelona `BCN`), que protege el sitio frente a peticiones automatizadas devolviendo un `403` ante `curl`.

Respecto al impacto de la **caché HTTP**, en `www.xunta.gal` y `www.pccomponentes.com` se aprecia un ahorro masivo en el volumen transferido al recargar con caché activa (pasando de `7,1 MB` a `91,9 kB` en la Xunta y de `2,5 MB` a `143 kB` en PcComponentes). En `www.lavozdegalicia.es`, aunque los recursos estáticos se sirven desde memoria caché, la página mantiene scripts de publicidad y telemetría en segundo plano que siguen generando peticiones continuas mientras la pestaña permanece abierta. Por último, en seguridad destacan las políticas **Content-Security-Policy (CSP)** aplicadas tanto en el diario como en la tienda online para mitigar ataques XSS.