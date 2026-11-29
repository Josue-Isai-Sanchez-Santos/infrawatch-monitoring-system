# InfraWatch Monitoring System v2.1.0 — Notas de lanzamiento

**Primera publicación formal de la línea 2.1**. El release corresponde al tag anotado [`v2.1.0`](https://github.com/Josue-Isai-Sanchez-Santos/infrawatch-monitoring-system/releases/tag/v2.1.0), asociado al commit `52a5eeb7fe953c2e6b0e92949fa83a10a78589c0`.

## Funcionalidades

- Backend Laravel 13 y panel Filament 3 con PostgreSQL 16.
- Inventario de hosts y servicios TCP, histórico de chequeos y alertas.
- Agente Python con autenticación por token, lectura idempotente y reintentos.
- Notificaciones Telegram en cola y actualizaciones en tiempo real con Reverb.
- Gráficas de CPU/RAM/disco por host, última lectura por `recorded_at` y índice para consulta.
- Policies de métricas/chequeos de solo lectura; protección del último administrador.

## Calidad y pruebas

- GitHub Actions de Backend CI con migraciones PostgreSQL, Pint, auditorías y compilación frontend: aprobado para el commit del release.
- 82 pruebas de Laravel y 606 aserciones aprobadas; 116 archivos verificados por Pint.
- 15 pruebas del agente Python aprobadas en el último commit de código del agente anterior al release.
- Escaneo Gitleaks aprobado para el commit del release.

## Requisitos y alcance

PHP >=8.4.1 <8.6; Laravel 13; Filament 3; PostgreSQL 16; Node 24 y Docker Compose v2 para entorno local.

**Límites conocidos:** la configuración Compose está destinada a desarrollo, no a exposición pública. Monitoring Control de v2.1.0 todavía intenta arrancar procesos del Scheduler/agente desde el contenedor web; se corregirá en una versión posterior. No hay prueba end-to-end completa de despliegue productivo.

## Recursos

[CHANGELOG](../CHANGELOG.md) · [Documentación](index.md) · [Security](../SECURITY.md) · [GitHub Actions](https://github.com/Josue-Isai-Sanchez-Santos/infrawatch-monitoring-system/actions).
