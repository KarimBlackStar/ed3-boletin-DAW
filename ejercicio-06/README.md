# Ejercicio 6

# Ejercicio 6: Nombres locales y cabecera Host

## 1. Añadir `tienda.local` y `blog.local` a `/etc/hosts`

Órdenes ejecutadas:

```bash
echo "127.0.0.1 tienda.local blog.local" | sudo tee -a /etc/hosts
getent hosts tienda.local blog.local
```

Salida obtenida:

```text
127.0.0.1 tienda.local blog.local
127.0.0.1       tienda.local blog.local
127.0.0.1       tienda.local blog.local
```

---

## 2. Peticiones con `curl -v` a `tienda.local` y `blog.local`

```bash
docker run -d --name web-hosts -p 127.0.0.1:8080:80 nginx:alpine
curl -v --noproxy '*' [http://tienda.local:8080/](http://tienda.local:8080/)
curl -v --noproxy '*' [http://blog.local:8080/](http://blog.local:8080/)
```

Salida para `tienda.local`:

```text
*   Trying 127.0.0.1:8080...
* Connected to tienda.local (127.0.0.1) port 8080 (#0)
> GET / HTTP/1.1
> Host: tienda.local:8080
> User-Agent: curl/7.81.0
> Accept: */*
> 
< HTTP/1.1 200 OK
< Server: nginx/1.31.6
< Date: Thu, 10 Dec 2026 11:49:00 GMT
< Content-Type: text/html
< Content-Length: 896
< Last-Modified: Tue, 15 Sep 2026 14:18:52 GMT
< Connection: keep-alive
< ETag: "6aa953cc-380"
< Accept-Ranges: bytes
```

Salida para `blog.local`:

```text
*   Trying 127.0.0.1:8080...
* Connected to blog.local (127.0.0.1) port 8080 (#0)
> GET / HTTP/1.1
> Host: blog.local:8080
> User-Agent: curl/7.81.0
> Accept: */*
> 
< HTTP/1.1 200 OK
< Server: nginx/1.31.6
< Date: Thu, 10 Dec 2026 11:49:00 GMT
< Content-Type: text/html
< Content-Length: 896
< Last-Modified: Tue, 15 Sep 2026 14:18:52 GMT
< Connection: keep-alive
< ETag: "6aa953cc-380"
< Accept-Ranges: bytes
```

Como se observa en las líneas `* Connected to tienda.local (127.0.0.1) port 8080` y `* Connected to blog.local (127.0.0.1) port 8080`, ambas peticiones llegan exactamente a la misma dirección IP (`127.0.0.1`) y contenedor Nginx, pero envían una cabecera `Host` distinta (`> Host: tienda.local:8080` y `> Host: blog.local:8080`).

---

## 3. Petición con `curl --resolve` sin usar `/etc/hosts`

Orden ejecutada:

```bash
curl -v --noproxy '*' --resolve foro.local:8080:127.0.0.1 [http://foro.local:8080/](http://foro.local:8080/)
```

Salida obtenida:

```text
* Added foro.local:8080:127.0.0.1 to DNS cache
* Hostname foro.local was found in DNS cache
*   Trying 127.0.0.1:8080...
* Connected to foro.local (127.0.0.1) port 8080 (#0)
> GET / HTTP/1.1
> Host: foro.local:8080
> User-Agent: curl/7.81.0
> Accept: */*
> 
< HTTP/1.1 200 OK
< Server: nginx/1.31.6
< Date: Thu, 10 Dec 2026 11:49:00 GMT
< Content-Type: text/html
< Content-Length: 896
< Last-Modified: Tue, 15 Sep 2026 14:18:52 GMT
< Connection: keep-alive
< ETag: "6aa953cc-380"
< Accept-Ranges: bytes
```

---

## 4. ¿Qué ocurriría al intentar usar esos nombres desde el navegador del equipo anfitrión y qué habría que hacer para que funcionasen?

* **¿Qué ocurriría?** El navegador del equipo anfitrión devolvería un error de resolución DNS (`DNS_PROBE_FINISHED_NXDOMAIN` o *"No se puede acceder a este sitio"*). Esto ocurre porque `/etc/hosts` se modificó únicamente dentro de la máquina virtual (sistema invitado), mientras que el navegador del equipo anfitrión consulta su propio archivo `hosts` y sus servidores DNS externos, donde no existe ningún registro para `tienda.local` ni `blog.local`.
* **¿Qué habría que hacer para que funcionasen?**
  1. **Exponer el puerto de Nginx hacia el anfitrión:** Publicar el contenedor en todas las interfaces (`-p 8080:80` en lugar de `-p 127.0.0.1:8080:80`) y asegurarse de que hay conectividad entre anfitrión y VM (mediante adaptador puente/solo anfitrión o redirección de puertos en VirtualBox).
  2. **Añadir los nombres en el archivo `hosts` del equipo anfitrión:** Editar `C:\Windows\System32\drivers\etc\hosts` (en Windows) o `/etc/hosts` (en Linux/macOS) añadiendo la IP de la VM asociada a ambos nombres (o `127.0.0.1` si se usa redirección de puertos):
     ```text
     192.168.56.101 tienda.local blog.local
     ```

---

## 5. Limpieza del entorno y de `/etc/hosts`

```bash
docker rm -f web-hosts
sudo sed -i '/tienda.local\|blog.local/d' /etc/hosts
getent hosts tienda.local blog.local
```

```text
web-hosts
(sin salida: ambos nombres han sido eliminados de /etc/hosts)
```

![img.png](capturas/img.png)

![img_1.png](capturas/img_1.png)

![img_2.png](capturas/img_2.png)
