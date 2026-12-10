# Ejercicio 08

# Ejercicio 8: Elegir un modelo de despliegue

## Tabla comparativa de modelos de despliegue

| Escenario | Modelo de despliegue | Proveedor de ejemplo | Responsabilidades propias | Responsabilidades del proveedor | Justificación |
| :--- | :--- | :--- | :--- | :--- | :--- |
| **1. El portfolio estático de un diseñador gráfico** | **PaaS Estático / Edge Hosting** (JAMstack) | Cloudflare Pages / Netlify / GitHub Pages | Código fuente estático (`HTML`, `CSS`, `JS`), optimización de imágenes, contenido del portfolio y configuración del dominio personalizado. | Infraestructura física, red, servidor web, distribución global mediante CDN, emisión/renovación automática de certificados SSL/TLS y disponibilidad del servicio. | Al tratarse de archivos estáticos sin lógica de servidor ni base de datos, un hosting estático con CDN ofrece tiempos de carga mínimos, cero mantenimiento de sistemas y coste gratuito dentro de los planes estándar para este volumen de tráfico. |
| **2. Una tienda online pequeña con tráfico estable, salvo en campañas como el Black Friday (x10)** | **PaaS con autoescalado** (o CaaS gestionado) | Render / Railway / AWS Elastic Beanstalk | Código de la aplicación, configuración de variables de entorno, esquema de la base de datos y definición de umbrales de autoescalado. | Sistema operativo, parches de seguridad, balanceo de carga, aprovisionamiento dinámico de nuevas instancias ante picos de tráfico y copias de seguridad de la base de datos gestionada. | Permite mantener unos costes fijos muy bajos durante los meses de tráfico estable y escalar horizontalmente de forma automática durante campañas puntuales como el Black Friday sin tener que sobredimensionar ni administrar servidores todo el año. |
| **3. Una aplicación de un centro de salud que guarda datos de pacientes** | **IaaS / Cloud Privado con cumplimiento normativo** (o entorno On-Premise / nube soberana) | AWS (región UE con acuerdo RGPD/ENS) / OVHcloud Healthcare | Administración y endurecimiento (*hardening*) del sistema operativo, cifrado de datos en tránsito y en reposo con claves propias, control estricto de accesos, auditoría de logs y copias de seguridad cifradas. | Seguridad física de los centros de datos, virtualización, aislamiento de red subyacente, hardware y certificaciones de cumplimiento normativo (ISO 27001, ENS, RGPD). | Los datos sanitarios son datos especialmente protegidos (categoría especial según el RGPD). Se exige control total sobre la ubicación geográfica de los servidores, el cifrado de discos/bases de datos y las auditorías de acceso para garantizar la confidencialidad e integridad. |

---

## Estimación opcional de coste mensual (Escenario 2: Tienda online en Render)

* **Servicio Web (Aplicación con autoescalado):** Instancia *Starter* (512 MB RAM, 0.5 CPU) -> **7 $/mes** en meses normales (con escalado temporal a 2-3 réplicas durante los días de Black Friday: ~3 $ adicionales).
* **Base de datos PostgreSQL gestionada:** Plan *Basic* (1 GB RAM, 10 GB SSD, backups diarios automáticos) -> **7 $/mes**.
* **Coste total estimado:** **~14 $/mes** en operación habitual (~17 $/mes en noviembre por el pico de tráfico).