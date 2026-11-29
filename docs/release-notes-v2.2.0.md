# InfraWatch Monitoring System v2.2.0 — Notas de lanzamiento

Versión MINOR preparada para publicación. Validaciones locales realizadas el 29 de noviembre de 2026. La disponibilidad oficial y el commit publicado se verifican mediante el tag anotado `v2.2.0` y [GitHub Releases](https://github.com/Josue-Isai-Sanchez-Santos/infrawatch-monitoring-system/releases); estas notas por sí solas no certifican su publicación.

## Funcionalidades y correcciones

- Control de Monitoreo en Filament restringido a administradores, sin ejecución de procesos Linux ni administración remota de agentes.
- Docker `scheduler` ejecuta `monitor:services` cada minuto; las solicitudes manuales se almacenan en la cola `monitoring` y son procesadas por `monitoring-worker`.
- Bloqueo transaccional PostgreSQL compartido por ambos caminos; un intento concurrente se omite. SQLite conserva un bloqueo con caducidad para pruebas.
- Deduplicación transaccional de solicitudes manuales pendientes o reservadas; la notificación confirma el encolado, no la ejecución final.
- `init` centraliza Composer y las migraciones pendientes. Los servicios PHP esperan su finalización satisfactoria. Los procesos PHP de ejecución arrancan con comandos directos.
- PostgreSQL se publica en `127.0.0.1:5432` en lugar de todas las interfaces.
- Dependabot agrupa actualizaciones de versión menores y parches de Composer, npm, pip y GitHub Actions. Los cambios mayores conservan revisión independiente.
- Se conserva el parche Symfony de v2.1.1 y se integra la documentación de versiones anteriores.

## Dependencias integradas

| Paquete | Versión |
|---|---|
| Laravel Reverb | 1.14.0 |
| Laravel Tinker | 3.2.0 |
| Laravel Pao | 1.1.6 |
| Collision | 8.9.6 |
| Laravel Echo | 2.6.3 |
| Pusher JS | 8.6.0 |
| Tailwind CSS | 4.3.5 |
| Vite | 8.3.8 |

Filament permanece en 3.3.54, Livewire en 3.8.12, Concurrently en 9.2.5 y el plugin `@tailwindcss/vite` en 4.3.2. No se incorporan los cambios mayores de Filament, Concurrently ni GitHub Actions. Las versiones reproducibles están en los archivos de bloqueo.

## Validación local del candidato

| Verificación | Resultado |
|---|---|
| PHPUnit 12.5.30, PostgreSQL 16 | 96 pruebas, 659 aserciones, salida 0 |
| PHPUnit 12.5.30, SQLite | 96 pruebas, 661 aserciones, salida 0 |
| Agente Python | 15 pruebas aprobadas |
| Laravel Pint | 122 archivos aprobados |
| Composer validate / check-platform-reqs | Correctos |
| Composer y npm audit | Sin vulnerabilidades reportadas en esa ejecución |
| npm ci / Vite build | Correctos |
| Docker Compose | `init` salida 0; ocho servicios de ejecución activos |
| Migraciones | 12 aplicadas |
| HTTP | `/`, `/up`, `/admin/login` 200; `/admin` sin sesión 302 |
| Concurrencia | Bloqueo entre conexiones independientes y ejecución posterior |
| Cola manual | Segunda solicitud rechazada; un trabajo procesado |
| Reverb | Suscripción real y recepción de `dashboard.updated` con `services_checked` |
| Scheduler | Ciclos consecutivos cada minuto, registros persistidos |
| Trabajos fallidos | Ninguno reportado al finalizar la comprobación |

Entorno: PHP 8.4.28, Laravel 13.44.1, Node 24.22.3. Las pruebas se ejecutaron contra una base PostgreSQL independiente y SQLite en memoria. No son pruebas de carga ni certificación de producción. El operador confirmó la conexión Echo/Pusher en el navegador, la recepción del evento y la recarga del dashboard. GitHub Actions del candidato todavía debe verificarse antes de etiquetar.

## Compatibilidad y actualización

No se incorporan migraciones nuevas ni cambios previstos en el contrato público de la API de métricas. La operación del panel y la publicación de PostgreSQL cambian deliberadamente. Si una herramienta remota dependía del puerto de base de datos expuesto, deberá usar un acceso autorizado por otro mecanismo.

Antes de actualizar: detener los servicios PHP y Vite, respaldar la base de datos, preservar `.env`, `.env.docker`, `APP_KEY`, credenciales y volúmenes. Usar el tag aprobado, `composer.lock` y `package-lock.json`; no ejecutar `composer update`, `npm update`, `migrate:fresh` ni `down -v` para una actualización normal. `init` ejecuta la instalación reproducible de Composer y las migraciones pendientes durante el arranque. Consultar [Docker](docker.md) y [operación](operations.md).

## Limitaciones

- Compose sigue siendo de desarrollo: `APP_DEBUG=true`, servidor Artisan, puertos HTTP/Reverb publicados y nombres de contenedores fijos. No exponer a Internet.
- Una transacción abarca el ciclo TCP; inventarios grandes pueden causar contención. No se ha medido escalabilidad.
- El job manual tiene timeout de 880 s y un intento; el worker, 890 s; `retry_after`, 960 s. Un trabajo interrumpido puede permanecer reservado hasta su recuperación. El Scheduler no tiene el mismo timeout.
- La comprobación TCP verifica conectividad, no la salud completa de una aplicación. Los agentes se administran en cada host.
- Sin garantía de ausencia de vulnerabilidades, disponibilidad o compatibilidad con despliegues no probados.

## Documentación

[Control de Monitoreo](monitoring-control.md) · [Arquitectura](architecture.md) · [Pruebas y CI](testing-ci.md) · [Versiones y releases](releases.md)
