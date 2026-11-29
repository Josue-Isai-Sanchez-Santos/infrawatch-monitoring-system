# Versionado, tags y releases de InfraWatch

## Principio

Un tag es una referencia **inmutable por convención** a un commit concreto; un GitHub Release agrega descripción y artefactos a una etiqueta. No corresponde marcar una versión histórica como si el código actual fuera el código de entonces.

## Estado de la numeración

InfraWatch adopta **Semantic Versioning 2.0.0** como política de versionado.

### Historial del proyecto

- **V1.0:** primera etapa funcional del sistema, con Laravel, Filament, PostgreSQL y los modelos básicos de infraestructura. No se ha identificado un release oficial histórico.
- **V2.0:** consolidación del monitoreo TCP, agente Python, dashboard, Telegram, roles, Docker Compose y actualizaciones mediante WebSocket. Se considera un hito funcional documentado, no un release histórico certificado.
- **v2.1.0:** primera publicación formal de la línea 2.1. Consolida correcciones de seguridad, protección de administradores, mejoras de historial, pruebas deterministas, auditorías de dependencias, integración continua y documentación técnica.

La versión `v2.1.0` cuenta con una etiqueta Git y un [release oficial](https://github.com/Josue-Isai-Sanchez-Santos/infrawatch-monitoring-system/releases/tag/v2.1.0).

### InfraWatch v2.1.1

- **v2.1.1:** actualización PATCH de mantenimiento y seguridad.
- Actualización de dependencias Symfony.
- Sin nuevas funcionalidades ni migraciones.
- Validaciones locales con SQLite, PostgreSQL, PHPUnit y Vite.
- Versión formal publicada el 29 de noviembre de 2026 (UTC).
- Commit asociado al tag: `d56e0a68757b167d5b8bb857e0b593f49032f210`.
- [Release oficial v2.1.1](https://github.com/Josue-Isai-Sanchez-Santos/infrawatch-monitoring-system/releases/tag/v2.1.1).

Consulta las [notas de lanzamiento de v2.1.1](release-notes-v2.1.1.md).

### Política de versiones futuras

| Tipo | Criterio | Ejemplo |
|---|---|---|
| PATCH | Correcciones de errores, vulnerabilidades y actualizaciones compatibles | `2.1.0` → `2.1.1` |
| MINOR | Nuevas funcionalidades que conservan compatibilidad | `2.1.0` → `2.2.0` |
| MAJOR | Cambios incompatibles en API, configuración, contratos o integraciones | `2.x` → `3.0.0` |

Las actualizaciones propuestas por Dependabot no se fusionarán automáticamente. Cada cambio deberá superar las verificaciones correspondientes y ser revisado antes de incorporarse a `master`.

Una migración interna importante, como Filament 3 a Filament 5, no obliga por sí sola a incrementar MAJOR; la decisión dependerá de si rompe compatibilidad pública.

### Mantenimiento

- `master` representa la línea principal de desarrollo.
- Los tags `vX.Y.Z` identifican versiones publicadas y no deben modificarse después de su publicación.
- Las correcciones de seguridad se priorizarán según gravedad, exposición y compatibilidad.
- No se garantiza mantenimiento indefinido de versiones antiguas.
- Las vulnerabilidades deberán reportarse conforme a [SECURITY.md](../SECURITY.md).

El historial detallado de modificaciones se encuentra en [CHANGELOG.md](../CHANGELOG.md).

## Identificar el commit histórico de V2.0

Desde la raíz del clon:

```bash
git fetch origin --tags
git tag --list 'v*' --sort=version:refname
git log --oneline --decorate --all --max-count=80
git log --oneline -- README.md
```

Busca un commit **anterior a los cambios posteriores a V2.0**, con todas las características anunciadas en ese hito, y verifica su árbol. Nunca selecciones un commit únicamente por su fecha o por la etiqueta que desees crear. Si no puede determinarse con evidencia, no inventes el tag.

## Versiones verificadas

### v2.1.0

Primera publicación formal del proyecto, publicada el 26 de
noviembre de 2026 (UTC).

- Tag: `v2.1.0`.
- Commit: `52a5eeb7fe953c2e6b0e92949fa83a10a78589c0`.
- [Notas de lanzamiento](release-notes-v2.1.0.md).

### v2.1.1

Parche de seguridad publicado el 29 de noviembre de 2026 (UTC).

- Tag: `v2.1.1`.
- Commit: `d56e0a68757b167d5b8bb857e0b593f49032f210`.
- [Notas de lanzamiento](release-notes-v2.1.1.md).

Los tags publicados no deben modificarse ni reutilizarse.

## Preparación de InfraWatch v2.2.0

El candidato cuenta con validación local del backend, agente y servicios Docker. La revisión de navegador fue confirmada por el operador; la publicación formal requiere las comprobaciones CI aplicables.

### Alcance

- Rediseño del panel Monitoring Control.
- Worker dedicado para la cola `monitoring`.
- Ejecución automática mediante Docker Scheduler.
- Protección frente a ejecuciones TCP simultáneas.
- Administración independiente de agentes Python.
- Integración de las actualizaciones seleccionadas de Dependabot.
- Conservación de los parches Symfony de v2.1.1.

### Requisitos específicos de publicación

1. Verificar los archivos de bloqueo de Composer y npm.
2. Validar el Scheduler y los trabajos manuales.
3. Comprobar la autorización del panel.
4. Ejecutar pruebas de concurrencia con PostgreSQL.
5. Validar Reverb, Echo y Pusher.
6. Ejecutar PHPUnit, Pint y las pruebas del agente Python.
7. Completar las auditorías de dependencias.
8. Finalizar CHANGELOG y notas de lanzamiento.
9. Aprobar las verificaciones CI correspondientes.
10. Crear el tag únicamente sobre el commit aprobado de master.

Consulta las [notas de lanzamiento de v2.2.0](release-notes-v2.2.0.md).

## Procedimiento para publicar nuevas versiones

Cada versión deberá corresponder a un commit aprobado de `master`.

### Preparación

1. Crear una rama independiente para la versión o corrección.
2. Implementar los cambios previstos.
3. Ejecutar las pruebas locales correspondientes.
4. Actualizar CHANGELOG, documentación y notas de lanzamiento.
5. Ejecutar las auditorías de dependencias.
6. Crear un pull request hacia `master`.

### Validación

Antes de publicar:

- Backend CI debe finalizar correctamente.
- Python Agent CI debe finalizar correctamente cuando corresponda.
- Gitleaks debe finalizar correctamente.
- No deben existir avisos de seguridad pendientes de evaluación.
- El código y la documentación deben coincidir.
- Los cambios incompatibles deben identificarse explícitamente.

### Etiquetado

Después de fusionar el pull request:

1. Actualizar `master` desde el repositorio remoto.
2. Verificar que el árbol de trabajo esté limpio.
3. Confirmar el SHA aprobado.
4. Comprobar que la etiqueta de destino no exista.
5. Crear una etiqueta Git anotada sobre el commit aprobado.
6. Publicar únicamente la nueva etiqueta.

No deben sobrescribirse etiquetas publicadas.

Las correcciones posteriores deberán recibir un nuevo número
de versión de acuerdo con Semantic Versioning.

## Publicar GitHub Release

1. Abrir [Releases](https://github.com/Josue-Isai-Sanchez-Santos/infrawatch-monitoring-system/releases).
2. Seleccionar `Draft a new release` y elegir un **tag ya verificado**.
3. Documentar cambios principales, compatibilidad PHP/BD, pruebas y problemas conocidos.
4. Revisar el preview, referencias y artefactos antes de publicar.
5. No anunciar seguridad perfecta ni uptime garantizado.

## Lista de verificación

- [ ] La etiqueta corresponde al código que se describe.
- [ ] Todas las pruebas CI relevantes pasaron en ese SHA.
- [ ] `composer audit --locked` y `npm audit` no muestran avisos sin evaluar.
- [ ] No hay secretos en commits, archivos ni capturas.
- [ ] Están actualizados README, CHANGELOG, SECURITY y documentación de upgrade.
- [ ] La BD tiene plan de backup/restore y migraciones revisadas.
- [ ] Se enumeran limitaciones conocidas y diferencias de versiones.

Referencias: [GitHub Releases](https://docs.github.com/en/repositories/releasing-projects-on-github/about-releases) y [Semantic Versioning](https://semver.org/lang/es/).
