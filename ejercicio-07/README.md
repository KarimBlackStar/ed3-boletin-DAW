# Ejercicio 07

# Ejercicio 7: De la arquitectura lógica al despliegue

## 1. Capas lógicas de la aplicación

1. **Capa de presentación (Frontend / Interfaz de usuario):** Proporciona la interfaz web responsive (accesible desde móvil y ordenador) donde los socios inician sesión, visualizan la disponibilidad de pistas por franja horaria y gestionan sus reservas o cancelaciones.
2. **Capa de negocio (Backend / Lógica de aplicación):** Implementa las reglas funcionales del club deportivo (control de horarios de apertura, límite de reservas activas por socio, antelación mínima/máxima, validación de cuotas) y gestiona el control de concurrencia para evitar que dos socios reserven la misma pista en la misma franja entre las 20:00 y las 22:00.
3. **Capa de datos (Persistencia):** Almacena de forma duradera e íntegra los datos de socios, pistas, horarios, tarifas y el registro transaccional de reservas.

---

## 2. Propuesta de despliegue en niveles físicos

Se propone un despliegue en **2 niveles físicos** sobre una plataforma gestionada (**PaaS / Cloud**), eliminando la necesidad de administrar servidores, sistemas operativos o parches de seguridad al no contar el club con personal técnico propio:

```mermaid
flowchart TB
    Socios["Socios del Club (~600)<br/>(Navegador Web / Móvil)"] -->|HTTPS :443| Edge["Proxy Inverso / Balanceador + CDN<br/>(Gestionado por la plataforma PaaS)"]
    subgraph Nivel1["Nivel 1: Computación (Contenedor Gestionado)"]
        App["Aplicación Web Monolítica<br/>(Frontend + Backend API)"]
    end
    subgraph Nivel2["Nivel 2: Persistencia (DBaaS)"]
        DB[("Base de Datos Relacional<br/>(PostgreSQL Gestionado)")]
    end
    Edge -->|HTTP interno| App
    App -->|TCP :5432 TLS| DB
```

---

## 3. Elección entre monolito y microservicios

* **Elección:** **Arquitectura monolítica** (monolito modular).
* **Justificación:**
  * **Ausencia de equipo técnico propio:** El club no dispone de personal de sistemas ni DevOps para mantener múltiples servicios independientes, orquestadores, colas de mensajería o trazabilidad distribuida.
  * **Escala y dominio acotados:** Con 600 socios y una funcionalidad muy concreta (reservas de pistas), un monolito modular es mucho más rápido de desarrollar, probar y desplegar como una única unidad.
  * **Integridad transaccional sencilla:** Al concentrar la lógica y el acceso a la base de datos en un único servicio, resulta directo garantizar transacciones ACID para bloquear una pista durante la franja punta (20:00–22:00) sin complejidad distribuida ni sobrecostes de infraestructura.

---

## 4. Modelo de renderizado e implicaciones para el despliegue

* **Elección:** **SPA (Single Page Application)** servida como archivos estáticos junto con una API REST en el mismo backend (o bien **SSR** ligero renderizado en servidor). Optando por **SPA + API**:
* **Implicaciones para el despliegue:**
  * **Absorción del pico de tráfico (20:00–22:00):** Los archivos estáticos del frontend (`HTML`, `CSS`, `JavaScript`) se cachean en la CDN o en el servidor web. De este modo, cuando decenas de socios entran a la vez a las 20:00 a reservar, el servidor de aplicaciones no pierde ciclos de CPU generando HTML repetitivo y se dedica exclusivamente a responder peticiones ligeras en formato JSON para consultar huecos libres y registrar reservas.
  * **Despliegue unificado:** El bundle compilado de la SPA se empaqueta junto al backend (o se sirve desde el mismo proxy inverso), manteniendo un único artefacto desplegable.

---

## 5. Cómo evitar los problemas de CORS si frontend y API fueran componentes separados

Si el frontend y la API se despliegan como componentes separados, existen dos estrategias para evitar bloqueos por **CORS (Cross-Origin Resource Sharing)** en el navegador:

1. **Servir ambos bajo el mismo origen mediante un Proxy Inverso (solución recomendada):** Configurar un proxy inverso (como Nginx o el enrutador de la plataforma) bajo un único dominio y puerto (por ejemplo, `https://reservas.clubdeportivo.es/` para el frontend y `https://reservas.clubdeportivo.es/api/` para el backend). Al coincidir esquema, dominio y puerto, el navegador los considera el **mismo origen (*Same-Origin*)** y no aplica restricciones CORS.
2. **Configurar cabeceras CORS explícitas en la API:** Si ambos componentes residen en dominios o subdominios distintos (`app.club.es` y `api.club.es`), configurar la API para responder a las peticiones *preflight* (`OPTIONS`) y a las peticiones reales con las cabeceras `Access-Control-Allow-Origin: https://app.club.es`, `Access-Control-Allow-Methods` y `Access-Control-Allow-Headers` restringidas exclusivamente al dominio del frontend.