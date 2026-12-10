# Ejercicio 5


# Ejercicio 5: Identificar componentes y roles

## 1. Sitio de documentación estático generado con Docusaurus y publicado en GitHub Pages

```mermaid
flowchart LR
    Cliente["Usuario / Navegador<br/>(Internet)"] -->|HTTPS :443| CDN["CDN / Caché Perimetral<br/>(Fastly / GitHub CDN)"]
    CDN -->|HTTPS :443| Pages["Servidor Web Estático<br/>(GitHub Pages)"]
    Repo["Repositorio Git + CI/CD<br/>(GitHub Actions)"] -.->|Compilación HTML/CSS/JS| Pages
```

* **Componentes, roles y productos:**
  * **Cliente (Navegador web):** Realiza peticiones `GET` sobre HTTPS para descargar los archivos estáticos y ejecuta el JavaScript de navegación de la SPA generada.
  * **CDN / Caché perimetral (Fastly):** Distribuye los recursos estáticos desde nodos cercanos geográficamente al usuario, reduce la latencia y gestiona automáticamente los certificados TLS.
  * **Servidor web estático (GitHub Pages):** Aloja y entrega directamente los archivos HTML, CSS y JS previamente generados, sin ejecutar lógica en servidor ni consultar bases de datos.
  * **Sistema de integración continua (GitHub Actions):** Compila el código fuente de Docusaurus cada vez que se sube un cambio al repositorio y despliega el resultado estático (solo interviene en tiempo de construcción, no en cada petición).
* **Accesibilidad desde Internet:**
  * **Accesibles desde Internet:** La **CDN** y el **Servidor Web Estático** (públicos en los puertos 80 y 443).
  * **No accesibles desde Internet (en tiempo de ejecución):** El entorno de compilación **CI/CD** y el código fuente (en caso de ser un repositorio privado).

---

## 2. Tienda online con WordPress y WooCommerce alojada en un VPS

```mermaid
flowchart LR
    Cliente["Cliente / Navegador<br/>(Internet)"] -->|HTTPS :443| Proxy["Servidor Web / Proxy Inverso<br/>(Nginx)"]
    Proxy -->|FastCGI :9000<br/>Red interna| PHP["Servidor de Aplicaciones<br/>(PHP-FPM + WordPress/WooCommerce)"]
    PHP -->|TCP :3306<br/>Red interna| DB[("Base de Datos Relacional<br/>(MariaDB / MySQL)")]
    PHP -->|TCP :6379<br/>Red interna| Cache[("Caché en Memoria<br/>(Redis)")]
```

* **Componentes, roles y productos:**
  * **Servidor Web / Proxy Inverso (Nginx):** Es el único punto de entrada expuesto; termina el cifrado TLS/HTTPS, sirve directamente los archivos estáticos (imágenes de productos, hojas de estilo, scripts) y delega las peticiones dinámicas (`.php`) al servidor de aplicaciones.
  * **Servidor de Aplicaciones (PHP-FPM):** Interpreta y ejecuta el código PHP del núcleo de WordPress y de WooCommerce (gestión del carrito, cálculo de impuestos, tramitación de pedidos y pasarelas de pago).
  * **Base de Datos Relacional (MariaDB / MySQL):** Almacena de forma persistente y estructurada el catálogo de productos, el stock, las cuentas de clientes y los pedidos.
  * **Caché de objetos y sesiones (Redis):** Almacena en RAM resultados de consultas frecuentes y datos de sesión para acelerar las respuestas y reducir la carga sobre la base de datos.
* **Accesibilidad desde Internet:**
  * **Accesible desde Internet:** Únicamente el **Servidor Web / Proxy Inverso (Nginx)** en los puertos 80 y 443.
  * **No accesibles desde Internet:** **PHP-FPM** (puerto 9000), **MariaDB/MySQL** (puerto 3306) y **Redis** (puerto 6379), que deben escuchar exclusivamente en `127.0.0.1` o dentro de una red privada aislada.

---

## 3. Aplicación de reservas (React + Node.js + PostgreSQL) con picos de tráfico

```mermaid
flowchart LR
    Cliente["Usuario / Navegador<br/>(Internet)"] -->|HTTPS :443| CDN["CDN / Almacenamiento Estático<br/>(Cloudflare + S3 / Nginx)"]
    Cliente -->|HTTPS :443 /api| LB["Balanceador de Carga<br/>(Nginx / AWS ALB)"]
    LB -->|HTTP :3000<br/>Red privada| API1["API Node.js (Instancia 1)"]
    LB -->|HTTP :3000<br/>Red privada| API2["API Node.js (Instancia N)"]
    API1 & API2 -->|TCP :6379<br/>Red privada| Redis[("Caché y Bloqueo Distribuido<br/>(Redis)")]
    API1 & API2 -->|TCP :5432<br/>Red privada| DB[("Base de Datos Relacional<br/>(PostgreSQL)")]
```

* **Componentes, roles y productos:**
  * **CDN y alojamiento estático (Cloudflare + S3 / Nginx):** Sirve los archivos estáticos compilados del frontend en React desde nodos distribuidos, absorbiendo las descargas de interfaz sin consumir recursos del backend.
  * **Balanceador de Carga (AWS ALB / Nginx):** Recibe el tráfico entrante hacia la API y lo reparte equilibradamente entre varias réplicas del servidor de aplicaciones, permitiendo escalar horizontalmente durante los picos puntuales de reservas.
  * **Servidores de Aplicación (Node.js con Express/Fastify):** Ejecutan la lógica de negocio de la API REST de manera *stateless* (sin guardar estado en memoria local para que cualquier instancia pueda atender cualquier petición).
  * **Caché y bloqueo distribuido (Redis):** Guarda sesiones compartidas entre las réplicas de Node.js y gestiona bloqueos temporales (*locks*) para evitar que dos usuarios reserven simultáneamente la misma plaza durante un pico de tráfico.
  * **Base de Datos Relacional (PostgreSQL):** Garantiza la persistencia y la integridad transaccional (propiedades ACID) de las reservas confirmadas.
* **Accesibilidad desde Internet:**
  * **Accesibles desde Internet:** La **CDN** (para servir el frontend React) y el **Balanceador de Carga** (punto de acceso público a la API).
  * **No accesibles desde Internet:** Las **instancias de Node.js**, **Redis** y **PostgreSQL**, desplegados en subredes privadas sin dirección IP pública.