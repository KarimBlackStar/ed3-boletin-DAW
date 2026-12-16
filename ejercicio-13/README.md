# Ejercicio 13

## Arquitectura y archivos del proyecto

Los archivos del proyecto (`compose.yaml` y `conf/default.conf`) se incluyen en esta carpeta (`ejercicio-13/`). El despliegue consta de un balanceador de carga Nginx (`lb`) que distribuye el tráfico entrante entre dos instancias backend (`app1` y `app2`):

### Configuración de `compose.yaml`

```yaml
services:
  lb:
    image: nginx:stable-alpine
    ports:
      - "127.0.0.1:8080:80"
    volumes:
      - ./conf:/etc/nginx/conf.d:ro
    depends_on:
      - app1
      - app2

  app1:
    image: mccutchen/go-httpbin

  app2:
    image: mccutchen/go-httpbin
```

### Configuración del balanceador (`conf/default.conf`)

```nginx
upstream backend_pool {
    server app1:8080 max_fails=2 fail_timeout=10s;
    server app2:8080 max_fails=2 fail_timeout=10s;
}

server {
    listen 80;
    server_name localhost;

    location / {
        proxy_pass http://backend_pool;
        proxy_set_header Host $host;
        proxy_set_header X-Real-IP $remote_addr;
        proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
        proxy_next_upstream error timeout http_502 http_503 http_504;

        add_header X-Upstream-Addr $upstream_addr always;
    }
}
```

---

## 1. Comprobación del reparto de carga (Round-Robin) y tolerancia a fallos

Órdenes ejecutadas:

```bash
docker compose up -d

# 6 peticiones consecutivas para observar el alternado de réplicas
for i in {1..6}; do
  echo -n "Petición $i -> "
  curl -sI --noproxy '*' http://localhost:8080/get | grep -i "X-Upstream-Addr:"
done

# Detener app1 para simular la caída de un nodo y comprobar continuidad del servicio
docker compose stop app1
for i in {1..4}; do
  echo -n "Petición tras caída $i -> "
  curl -sI --noproxy '*' http://localhost:8080/get | grep -iE "^HTTP/|X-Upstream-Addr:" | tr '\n' ' '
  echo ""
done
```

Salida obtenida:

![img.png](img.png)

---

## 2. Cuestiones sobre algoritmos de balanceo, salud de nodos y estado de sesiones

* **¿Qué algoritmo de balanceo utiliza Nginx por defecto y qué otras estrategias ofrece?**
  Por defecto utiliza **Round-Robin** (reparto secuencial equitativo: una petición a cada servidor por turnos). Además, permite configurar:
  * **Weighted Round-Robin (`weight=N`):** Asigna mayor proporción de tráfico a los servidores con mayor capacidad de hardware.
  * **`least_conn`:** Envía cada nueva petición al servidor que tenga menos conexiones activas en ese momento (ideal cuando unas peticiones tardan mucho más que otras).
  * **`ip_hash`:** Calcula un *hash* a partir de la IP del cliente para dirigir siempre al mismo usuario hacia la misma instancia backend.
* **¿Qué ocurre cuando una réplica cae (`docker compose stop app1`)?**
  Gracias a los chequeos pasivos (`max_fails=2 fail_timeout=10s`) y a la directiva `proxy_next_upstream`, cuando Nginx intenta conectar con `app1` y recibe un error de conexión, reintenta automáticamente la misma petición contra `app2` sin devolver error al cliente (`200 OK`) y marca `app1` como temporalmente no disponible durante 10 segundos antes de volver a comprobar si se ha recuperado.
* **¿Por qué las aplicaciones detrás de un balanceador deben ser *stateless* (sin estado local)?**
  Porque dos peticiones consecutivas del mismo usuario pueden ser atendidas por réplicas distintas (`app1` y después `app2`). Si la aplicación guardase las sesiones de usuario o los archivos subidos en la memoria o disco local de cada contenedor, el usuario perdería su sesión al saltar de una réplica a otra. Por ello, el estado debe externalizarse a un almacenamiento compartido (como **Redis** para sesiones o una **base de datos / almacenamiento de objetos** centralizado).