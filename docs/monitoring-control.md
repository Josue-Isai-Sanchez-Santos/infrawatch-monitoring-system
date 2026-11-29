# Control de monitoreo en Docker — línea v2.2

## Objetivo

En InfraWatch, **Docker Compose administra los procesos** y **Filament administra solicitudes de monitoreo**, sin acceso al motor Docker ni a procesos del host. Esta separación evita duplicar Laravel Scheduler y evita ejecutar comandos `nohup`, `ps` o `kill` desde PHP web.

## Arquitectura

```text
[Admin en Filament]
       |
       | Solicitar chequeo TCP (con autorización del servidor)
       v
[Tabla jobs, cola monitoring] --> [contenedor monitoring-worker]
                                           |
                                           | php artisan monitor:services
                                           v
                               [bloqueo PostgreSQL/cache_locks]
                                           ^
                                           |
                       [contenedor scheduler: schedule:work]

[Agente Python en cada host] --> [API Laravel] --> [métricas]
```

- **scheduler** es el único proceso automático: ejecuta `schedule:work` y la tarea `monitor:services` cada minuto.
- **monitoring-worker** consume exclusivamente la cola `monitoring`, con `--timeout=890` y `DB_QUEUE_RETRY_AFTER=960`.
- **queue** consume la cola `default` para Telegram y otros trabajos.
- **broadcast-worker** consume la cola `broadcasts` para eventos Reverb.
- **app** contiene las peticiones web, sin administrar directamente los procesos Linux del host.
- Los agentes Python corren en los equipos monitoreados. **No es correcto arrancar un agente remoto desde el backend** sin diseñar un protocolo seguro de administración remota.

## Bloqueos

`monitor:services` adquiere `Cache::store('database')->lock('infrawatch:tcp-services', 900)`, antes de leer servicios. Este lock es común al scheduler y al trabajo manual y se libera con `finally`. Si otro chequeo ya posee el bloqueo, el segundo intento termina sin comprobar servicios.

La protección `Schedule::withoutOverlapping(10)` permanece como defensa adicional para ejecuciones automáticas; **no sustituye** al lock compartido con los trabajos manuales.

Limitación: si un chequeo excediera los 900 segundos, el bloqueo podría caducar antes de terminar. Se debe dimensionar la duración según número de servicios y tiempos de espera, y revisar la segmentación para inventarios mayores. La cola no ofrece seguimiento individual del resultado final en el panel; la notificación confirma **encolado**, no ejecución final.

## Instalar y validar (desarrollo)

Desde `backend/`:

```bash
docker compose --env-file .env.docker config --quiet
docker compose --env-file .env.docker up -d --build monitoring-worker scheduler queue broadcast-worker app reverb
docker compose --env-file .env.docker ps
docker compose --env-file .env.docker logs --tail=100 monitoring-worker scheduler
```

No borres volúmenes: **no ejecutes** `docker compose down -v`, ni `php artisan migrate:fresh` en una base con datos valiosos.

En el panel Filament, abre **Control de Monitoreo** como administrador y pulsa **Solicitar chequeo TCP**. Revisa los registros después del procesamiento:

```bash
docker compose --env-file .env.docker logs --tail=150 monitoring-worker
# Ver las últimas comprobaciones en la BD o en la tabla del panel.
```

Para comprobar el scheduler y el estado real de contenedores:

```bash
docker compose --env-file .env.docker ps scheduler monitoring-worker
docker compose --env-file .env.docker logs --tail=100 scheduler monitoring-worker
```

El número de hosts que reportaron en cinco minutos y la fecha del último chequeo son **indicadores de datos**, no garantías de salud de Docker. Si no hay servicios registrados, puede no existir un último chequeo aunque el scheduler funcione.

## Agentes Python

En cada host monitoreado, instala y controla el agente con un entorno virtual propio (o systemd, según [operaciones del agente](agent-operations.md)):

```bash
cd /ruta/al/repositorio
python3 -m venv agent/.venv
agent/.venv/bin/python -m pip install -r agent/requirements.txt
# Configura agent/.env con credenciales privadas de ese host.
agent/.venv/bin/python agent/agent.py --once
```

La API del servidor registra las métricas por token de host. Filament no tiene acceso al proceso Python remoto.

## Pruebas

Los nuevos archivos `MonitoringControlTest.php`, `TcpMonitoringQueueTest.php` y `MonitoringComposeConfigurationTest.php` comprueban:

- acceso solamente del administrador;
- operación del botón `run_tcp_once` vía Livewire con `Queue::fake()`;
- ausencia de botones antiguos de start/stop del Scheduler/agente;
- trabajo real que ejecuta el comando con checker TCP simulado;
- bloqueo compartido que evita ejecución paralela;
- presencia del servicio `monitoring-worker` en Compose;
- información reciente de agentes sin consultar tokens secretos.

Además de PHPUnit, el funcionamiento real de la cola debe comprobarse en Docker; los tests no arrancan contenedores.

## Riesgos no resueltos por esta mejora

El Compose original sigue siendo un entorno de **desarrollo**, con `APP_DEBUG=true`, publicación de puertos y PostgreSQL 16 sin endurecimiento de red. No exponerlo a Internet sin un despliegue de producción independiente.

Referencias: [Laravel Queue](https://laravel.com/docs/13.x/queues), [Laravel Cache Locks](https://laravel.com/docs/13.x/cache#atomic-locks), [Filament 3 Actions Testing](https://filamentphp.com/docs/3.x/actions/testing), [Docker Compose](https://docs.docker.com/reference/cli/docker/compose/).
