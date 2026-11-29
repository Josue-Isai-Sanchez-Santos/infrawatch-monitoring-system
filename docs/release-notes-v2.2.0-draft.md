# InfraWatch Monitoring System v2.2.0 — Borrador de notas (NO PUBLICADO)

La versión 2.2.0 está **en desarrollo**. Este archivo no certifica que haya sido lanzada ni que sus pruebas ya pasaron.

## Objetivos funcionales

- Filament Monitoring Control orientado a Docker: elimina acciones `nohup`, PID y `kill` desde la aplicación web.
- Ejecución manual del monitor TCP mediante cola específica `monitoring` y un nuevo contenedor worker.
- Bloqueo atómico PostgreSQL compartido entre Scheduler y ejecuciones manuales.
- Mostrar hosts registrados, agentes recientes y última comprobación TCP sin confundirlo con salud del contenedor.
- Mantener agentes Python instalados en cada host, sin asumir ejecución dentro del backend.

## Actualizaciones de dependencias previstas

- Laravel Reverb 1.14.0, Tinker 3.2.0, Pao 1.1.6, Collision 8.9.6.
- Laravel Echo 2.6.3, Pusher JS 8.6.0, Tailwind CSS 4.3.5, Vite 8.3.8.
- **No** incluye migración de Filament 3 a 5 ni Concurrently 10.

## Compatibilidad y validación pendiente

- Conserva API de métricas y modelos existentes. No se ha planeado una migración de la base de datos para esta etapa.
- Backend CI, Agent CI y Gitleaks deben superar el SHA de release pertinente.
- Confirmar pruebas de acciones Livewire y bloqueo de concurrencia.
- Validar manualmente Reverb/Echo/Pusher en navegador y el nuevo worker de Docker.
- Revisar diferencias de `composer.lock`, `package.json`, `package-lock.json` y sus auditorías de seguridad.

## Limitaciones

El contenedor Docker sigue orientado a desarrollo, con puertos expuestos y `APP_DEBUG=true`. El panel no administra remotamente los agentes Python ni garantiza el estado real de los contenedores.

Al publicar, sustituir este texto de borrador por notas verificadas, con referencias al SHA de la etiqueta definitiva.
