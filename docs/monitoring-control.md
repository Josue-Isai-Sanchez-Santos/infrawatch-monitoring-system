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
                               [advisory lock transaccional PostgreSQL]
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

`monitor:services` utiliza `MonitoringLock::TCP`, un advisory lock transaccional de PostgreSQL sin caducidad fija. Scheduler y worker manual comparten la misma clave; si otro ciclo posee el bloqueo, el intento se omite. PostgreSQL libera el bloqueo al confirmar o revertir la transacción. SQLite conserva un bloqueo de caché para pruebas locales, con una caducidad de 900 segundos.

`ManualTcpMonitoringDispatcher` utiliza otra clave de bloqueo para serializar solicitudes y comprueba la tabla `jobs`: si existe un trabajo en la cola `monitoring`, pendiente o reservado, no agrega otro. La inserción utiliza la misma base de datos y no se difiere hasta después del commit.

La protección `Schedule::withoutOverlapping(10)` permanece como defensa adicional para ejecuciones automáticas; **no sustituye** al lock compartido con los trabajos manuales.

Limitaciones: un ciclo completo mantiene una transacción abierta; inventarios grandes pueden aumentar la contención y la duración. El trabajo manual tiene timeout de 880 segundos y un intento; el scheduler no tiene ese timeout. Si el worker se interrumpe, el trabajo reservado puede permanecer hasta el plazo de recuperación de la cola. No borrar trabajos ni bloqueos indiscriminadamente. El panel confirma encolado o informa que no agregó otro trabajo, no certifica la ejecución final.

## Instalar y validar (desarrollo)

Desde `backend/`:

```bash
docker compose --env-file .env.docker config --quiet
docker compose --env-file .env.docker up -d --build
docker compose --env-file .env.docker ps
docker compose --env-file .env.docker logs --tail=100 monitoring-worker scheduler
```

El servicio `init` ejecuta Composer y las migraciones una sola vez durante el arranque coordinado. Debe existir un `.env` válido con su `APP_KEY` antes de iniciar la aplicación. PostgreSQL publica el puerto 5432 únicamente en localhost. No ejecutes `composer install` mientras los procesos PHP comparten el directorio de dependencias.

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
- bloqueo compartido, contención entre sesiones PostgreSQL y liberación ante excepciones;
- rechazo de solicitudes duplicadas pendientes y reservadas;
- presencia del servicio `monitoring-worker` en Compose;
- información reciente de agentes sin consultar tokens secretos.

Además de PHPUnit, el funcionamiento real de la cola debe comprobarse en Docker; los tests no arrancan contenedores.

## Riesgos no resueltos por esta mejora

El Compose sigue siendo un entorno de **desarrollo**, con `APP_DEBUG=true` y publicación de los puertos de la aplicación. PostgreSQL 16 queda limitado a localhost desde el anfitrión. No exponerlo a Internet sin un despliegue de producción independiente.

Referencias: [Laravel Queue](https://laravel.com/docs/13.x/queues), [Laravel Cache Locks](https://laravel.com/docs/13.x/cache#atomic-locks), [Filament 3 Actions Testing](https://filamentphp.com/docs/3.x/actions/testing), [Docker Compose](https://docs.docker.com/reference/cli/docker/compose/).
