<x-filament-panels::page>
    @php($summary = $this->getMonitoringSummary())

    <div class="space-y-6">
        <x-filament::section>
            <x-slot name="heading">Estado del monitoreo</x-slot>

            <dl class="grid gap-4 text-sm text-gray-700 dark:text-gray-200 md:grid-cols-3">
                <div>
                    <dt class="font-semibold">Hosts registrados</dt>
                    <dd>{{ $summary['hosts'] }}</dd>
                </div>
                <div>
                    <dt class="font-semibold">Agentes con reporte reciente (5 min)</dt>
                    <dd>{{ $summary['recent_agents'] }}</dd>
                </div>
                <div>
                    <dt class="font-semibold">Último chequeo TCP registrado</dt>
                    <dd>{{ $summary['last_check'] ?? 'Sin lecturas' }}</dd>
                </div>
            </dl>

            <p class="mt-4 text-sm text-gray-600 dark:text-gray-300">
                Son indicadores de datos recibidos, no un estado de salud de los contenedores.
                Un sistema sin servicios registrados puede tener el Scheduler funcionando sin generar chequeos.
            </p>
        </x-filament::section>

        <x-filament::section>
            <x-slot name="heading">Ejecutar un chequeo TCP bajo demanda</x-slot>

            <div class="space-y-3 text-sm text-gray-600 dark:text-gray-300">
                <p>
                    El botón «Solicitar chequeo TCP» añade un trabajo a la cola <code>monitoring</code>.
                    El contenedor <code>monitoring-worker</code> procesa esa petición.
                    Los chequeos automáticos los ejecuta exclusivamente el servicio <code>scheduler</code>.
                </p>
                <p>
                    Las ejecuciones automáticas y manuales comparten un bloqueo transaccional
                    en PostgreSQL, sin caducidad fija. Si hay otro ciclo en curso, el nuevo
                    intento se omite. Solo se admite un trabajo manual pendiente o en ejecución.
                </p>
            </div>
        </x-filament::section>

        <x-filament::section>
            <x-slot name="heading">Administración de los servicios Docker</x-slot>

            <p class="text-sm text-gray-600 dark:text-gray-300">
                Para comprobar o reiniciar el Scheduler y el trabajador de monitoreo,
                utiliza Docker Compose desde la terminal del servidor, no desde esta página:
            </p>
            <pre class="mt-3 overflow-x-auto rounded-lg bg-gray-100 p-3 text-xs text-gray-900 dark:bg-gray-800 dark:text-gray-100">cd backend
docker compose --env-file .env.docker ps scheduler monitoring-worker
docker compose --env-file .env.docker logs --tail=100 scheduler monitoring-worker
docker compose --env-file .env.docker restart scheduler monitoring-worker</pre>
        </x-filament::section>

        <x-filament::section>
            <x-slot name="heading">Agentes Python</x-slot>

            <p class="text-sm text-gray-600 dark:text-gray-300">
                Cada agente se instala y administra en el host que mide. El contenedor Laravel
                no tiene acceso al sistema de archivos ni al entorno Python de esos equipos.
                Para ejecutarlo una vez en el host correspondiente:
            </p>
            <pre class="mt-3 overflow-x-auto rounded-lg bg-gray-100 p-3 text-xs text-gray-900 dark:bg-gray-800 dark:text-gray-100">cd /ruta/al/repositorio
agent/.venv/bin/python agent/agent.py --once</pre>
            <p class="mt-3 text-sm text-gray-600 dark:text-gray-300">
                Para mantenerlo activo utiliza systemd u otro supervisor del host.
                Consulta docs/agent-operations.md y docs/monitoring-control.md.
            </p>
        </x-filament::section>
    </div>
</x-filament-panels::page>
