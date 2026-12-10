# Ejercicio 2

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

![img_6.png](capturas/img_6.png)

