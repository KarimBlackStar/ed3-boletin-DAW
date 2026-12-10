# Ejercicio 3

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

![img_10.png](capturas/img_10.png)

LA VOZ DE GALICIA

![img_9.png](capturas/img_9.png)

PC COMPONENTES

![img_13.png](capturas/img_13.png)


- Con caché:

XUNTA

![img_7.png](capturas/img_7.png)

LA VOZ DE GALICIA

![img_11.png](capturas/img_11.png)

PC COMPONENTES

![img_12.png](capturas/img_12.png)

## Conclusión

Los sitios comerciales y de alto tráfico (el periódico y la tienda online) utilizan **HTTP/2** para multiplexar decenas de peticiones simultáneas y reducir la latencia de carga, mientras que el portal institucional (`www.xunta.gal`) responde sobre **HTTP/1.1** con servidor Apache. En el caso de `www.pccomponentes.com`, el tráfico pasa a través de la CDN y WAF de **Cloudflare** (nodo de Barcelona `BCN`), que protege el sitio frente a peticiones automatizadas devolviendo un `403` ante `curl`.

Respecto al impacto de la **caché HTTP**, en `www.xunta.gal` y `www.pccomponentes.com` se aprecia un ahorro masivo en el volumen transferido al recargar con caché activa (pasando de `7,1 MB` a `91,9 kB` en la Xunta y de `2,5 MB` a `143 kB` en PcComponentes). En `www.lavozdegalicia.es`, aunque los recursos estáticos se sirven desde memoria caché, la página mantiene scripts de publicidad y telemetría en segundo plano que siguen generando peticiones continuas mientras la pestaña permanece abierta. Por último, en seguridad destacan las políticas **Content-Security-Policy (CSP)** aplicadas tanto en el diario como en la tienda online para mitigar ataques XSS.