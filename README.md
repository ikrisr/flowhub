# FlowHub

FlowHub es una plataforma web de automatización desarrollada como proyecto académico para el curso **ISW-811 Aplicaciones Web utilizando Software Libre** de la carrera de Ingeniería del Software de la Universidad Técnica Nacional.

La plataforma permite crear automatizaciones siguiendo un flujo como:

> **Cuando ocurra un evento → evaluar condiciones → ejecutar una o más acciones**

Las automatizaciones se procesan de forma asíncrona utilizando RabbitMQ y un worker independiente.

---

## Uso académico

Este proyecto fue desarrollado exclusivamente con fines académicos como parte del **Segundo Proyecto Programado del curso ISW-811**.

**Universidad Técnica Nacional**  
**Carrera:** Ingeniería del Software  
**Curso:** ISW-811 Aplicaciones Web utilizando Software Libre  

### Desarrollado por

- **Kristel Ramires**
- **Krisley Castro**

---

## Tecnologías utilizadas

### Backend

- PHP 8.3
- Laravel 13

### Frontend

- Vue.js
- Inertia.js
- Vite
- Tailwind CSS

### Base de datos e infraestructura

- PostgreSQL
- RabbitMQ
- Apache
- Debian
- Vagrant
- systemd
- Git

### Integraciones

- GitHub
- Discord
- Gmail
- Google Calendar
- Slack
- LinkedIn
- Telegram
- Claude Desktop mediante MCP

---

## Funcionalidades principales

- Registro, inicio y cierre de sesión.
- Espacio de trabajo privado por usuario.
- CRUD de automatizaciones.
- Activación y desactivación de automatizaciones.
- Disparadores mediante webhook.
- Disparadores programados.
- Condiciones y filtros.
- Operadores AND y OR.
- Acciones secuenciales.
- Interpolación de datos entre disparadores y acciones.
- Conexiones OAuth con servicios externos.
- Historial de ejecuciones.
- Procesamiento asíncrono mediante RabbitMQ.
- Worker independiente.
- Reintentos con backoff.
- Idempotencia.
- Dead Letter Queue (DLQ).
- Autenticación de dos factores mediante TOTP.
- Integración con aplicaciones externas mediante MCP.

---

## Integraciones disponibles

| Servicio | Funcionalidad |
|---|---|
| GitHub | OAuth, webhooks y creación de issues |
| Discord | Envío de mensajes |
| Gmail | Envío de correos |
| Google Calendar | Creación de eventos |
| Slack | Envío de mensajes y creación de canales |
| LinkedIn | Conexión mediante OAuth |
| Claude Desktop | Consulta y activación de automatizaciones mediante MCP |
| Telegram | Integración en desarrollo |

---

# Arquitectura

FlowHub utiliza una arquitectura distribuida.

La aplicación web funciona como **productor**, RabbitMQ se utiliza como **broker de mensajería** y un worker independiente funciona como **consumidor** para ejecutar las acciones de las automatizaciones.

También intervienen servicios externos como proveedores OAuth, APIs, GitHub Webhooks, un túnel público para desarrollo y el servidor MCP.

## Diagrama de arquitectura

El siguiente diagrama muestra la arquitectura general de FlowHub y la comunicación entre la aplicación web, RabbitMQ, el worker y los servicios externos.

![Arquitectura general de FlowHub](public/images/diagrama.png)

---

# Requisitos

Antes de instalar FlowHub se requiere:

- Debian 12 o un entorno Linux equivalente.
- PHP 8.3 o superior.
- Composer.
- Node.js.
- npm.
- PostgreSQL.
- RabbitMQ.
- Apache.
- Git.

El proyecto fue desarrollado utilizando una máquina virtual administrada mediante Vagrant.

---

# Instalación

## 1. Clonar el repositorio

```bash
git clone <URL_DEL_REPOSITORIO>
cd flowhub
```

---

## 2. Instalar dependencias PHP

```bash
composer install
```

---

## 3. Instalar dependencias JavaScript

```bash
npm install
```

---

## 4. Crear el archivo de entorno

Copiar el archivo de ejemplo:

```bash
cp .env.example .env
```

Generar la clave de Laravel:

```bash
php artisan key:generate
```

---

# Configuración de PostgreSQL

Crear una base de datos para FlowHub.

Configurar en `.env`:

```env
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=flowhub
DB_USERNAME=flowhub
DB_PASSWORD=
```

Ejecutar las migraciones:

```bash
php artisan migrate
```

---

# Configuración de RabbitMQ

FlowHub utiliza RabbitMQ para procesar las automatizaciones de forma asíncrona.

Iniciar RabbitMQ:

```bash
sudo systemctl enable --now rabbitmq-server
```

Comprobar su estado:

```bash
sudo systemctl status rabbitmq-server
```

Configurar en `.env`:

```env
QUEUE_CONNECTION=rabbitmq

RABBITMQ_HOST=127.0.0.1
RABBITMQ_PORT=5672
RABBITMQ_USER=guest
RABBITMQ_PASSWORD=guest
RABBITMQ_VHOST=/
RABBITMQ_QUEUE=automations
RABBITMQ_DLQ_QUEUE=automations.failed
RABBITMQ_EXCHANGE=flowhub
RABBITMQ_EXCHANGE_TYPE=direct
RABBITMQ_ROUTING_KEY=
```

El proyecto utiliza:

```text
automations
```

como cola principal y:

```text
automations.failed
```

como Dead Letter Queue.

Para comprobar las colas:

```bash
sudo rabbitmqctl list_queues name messages arguments
```

---

# Configuración de Apache

El proyecto puede ejecutarse mediante un VirtualHost de Apache.

Ejemplo:

```apache
<VirtualHost *:80>
    ServerName flowhub.com
    ServerAlias www.flowhub.com

    DocumentRoot /home/vagrant/sites/flowhub/public

    <Directory /home/vagrant/sites/flowhub/public>
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
```

Habilitar el sitio:

```bash
sudo a2ensite flowhub.com.conf
sudo systemctl reload apache2
```

En el equipo anfitrión se debe agregar la dirección de la máquina virtual al archivo `hosts`.

Ejemplo:

```text
192.168.56.10 flowhub.com
```

Después la aplicación puede abrirse desde:

```text
http://flowhub.com
```

---

# Configuración del frontend

Para desarrollo:

```bash
npm run dev
```

Para generar los recursos de producción:

```bash
npm run build
```

Después de compilar puede limpiarse la caché:

```bash
php artisan optimize:clear
```

Si existe un archivo antiguo de Vite:

```bash
rm -f public/hot
```

---

# Configuración del worker

El worker debe ejecutarse independientemente de la aplicación web.

Puede iniciarse manualmente:

```bash
php artisan queue:work rabbitmq \
    --queue=automations \
    --sleep=3 \
    --tries=3 \
    --timeout=90
```

En el entorno utilizado para el proyecto también se configuró como servicio de systemd.

Comprobar el estado:

```bash
sudo systemctl status flowhub-worker
```

Iniciar:

```bash
sudo systemctl start flowhub-worker
```

Habilitar al arrancar:

```bash
sudo systemctl enable flowhub-worker
```

---

# Automatizaciones programadas

Los disparadores programados utilizan Laravel Scheduler.

Durante desarrollo:

```bash
php artisan schedule:work
```

En un servidor puede configurarse mediante cron para ejecutar:

```bash
php artisan schedule:run
```

cada minuto.

---

# Configuración OAuth

Para utilizar los proveedores externos es necesario registrar FlowHub como aplicación en cada servicio y obtener las credenciales correspondientes.

Los valores reales deben almacenarse únicamente en `.env`.

**Nunca se deben subir Client Secrets, tokens, contraseñas o claves privadas al repositorio.**

---

## GitHub

Configurar:

```env
GITHUB_CLIENT_ID=
GITHUB_CLIENT_SECRET=
GITHUB_REDIRECT_URI=
GITHUB_WEBHOOK_SECRET=
```

GitHub se utiliza para autenticación OAuth, acciones y disparadores mediante webhook.

---

## Google

Las credenciales de Google son utilizadas por Gmail y Google Calendar.

```env
GOOGLE_CLIENT_ID=
GOOGLE_CLIENT_SECRET=
GOOGLE_REDIRECT_URI=
```

---

## Discord

```env
DISCORD_CLIENT_ID=
DISCORD_CLIENT_SECRET=
DISCORD_REDIRECT_URI=
DISCORD_BOT_TOKEN=
```

---

## Slack

```env
SLACK_CLIENT_ID=
SLACK_CLIENT_SECRET=
SLACK_REDIRECT_URI=
```

---

## LinkedIn

```env
LINKEDIN_CLIENT_ID=
LINKEDIN_CLIENT_SECRET=
LINKEDIN_REDIRECT_URI=
```
---

# Configuración de webhooks y túnel público

Los servicios externos como GitHub necesitan acceder públicamente al endpoint de webhook de FlowHub.

Durante desarrollo se puede utilizar un túnel como **ngrok**.

Configurar en `.env`:

```env
WEBHOOK_BASE_URL=https://DOMINIO-PUBLICO
```

La URL generada debe ser utilizada en la configuración del webhook del proveedor.

Ejemplo:

```text
https://DOMINIO-PUBLICO/webhook/github/{webhook_token}
```

El túnel permite el siguiente flujo:

```text
GitHub
   ↓
Internet
   ↓
ngrok
   ↓
FlowHub
```

---

# Integración con Claude Desktop y MCP

FlowHub incluye como funcionalidad adicional una integración mediante **Model Context Protocol (MCP)**.

Esta integración permite que una aplicación compatible, como Claude Desktop, pueda consultar y activar automatizaciones autorizadas.

La comunicación sigue el flujo:

```text
Claude Desktop
      ↓
Servidor MCP
      ↓
FlowHub
      ↓
RabbitMQ
      ↓
Worker
```

La configuración interna utiliza:

```env
MCP_INTERNAL_SECRET=
```

Este valor debe mantenerse privado y no debe subirse al repositorio.

---

# Seguridad

FlowHub implementa diferentes medidas de seguridad:

- Las automatizaciones pertenecen al usuario que las creó.
- Las conexiones pertenecen al usuario autenticado.
- Los tokens OAuth se almacenan cifrados.
- `.env` no se incluye en Git.
- `.env.example` no contiene secretos reales.
- Los webhooks compatibles validan su firma.
- Se soporta autenticación de dos factores mediante TOTP.
- Los trabajos fallidos pueden enviarse a una Dead Letter Queue.

---

# Ejecutar el proyecto

Una vez realizada la instalación deben estar disponibles los siguientes servicios:

```text
Apache
PostgreSQL
RabbitMQ
FlowHub
Worker
Scheduler
```

Una configuración típica de desarrollo requiere:

```bash
sudo systemctl start apache2
sudo systemctl start postgresql
sudo systemctl start rabbitmq-server
sudo systemctl start flowhub-worker
```

Para el frontend:

```bash
npm run dev
```

Y para las automatizaciones programadas:

```bash
php artisan schedule:work
```

---

# Archivos de configuración

El proyecto incluye:

```text
.env.example
```

como plantilla de variables de entorno.

Para una nueva instalación:

```bash
cp .env.example .env
php artisan key:generate
```

Después deben completarse las credenciales de base de datos, RabbitMQ y proveedores externos.

---

# Control de versiones

FlowHub utiliza Git como sistema de control de versiones.

El repositorio no debe contener:

- `.env`
- Tokens OAuth
- Client Secrets
- Bot Tokens
- Contraseñas
- Claves privadas

Antes de entregar se recomienda comprobar:

```bash
git status
```

y verificar que `.env` no esté versionado:

```bash
git ls-files .env
```

---

