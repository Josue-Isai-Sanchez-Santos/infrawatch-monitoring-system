# Versionado, tags y releases de InfraWatch

## Principio

Un tag es una referencia **inmutable por convención** a un commit concreto; un GitHub Release agrega descripción y artefactos a una etiqueta. No corresponde marcar una versión histórica como si el código actual fuera el código de entonces.

## Estado de la numeración

InfraWatch adopta **Semantic Versioning 2.0.0** como política de versionado.

### Historial del proyecto

- **V1.0:** primera etapa funcional del sistema, con Laravel, Filament, PostgreSQL y los modelos básicos de infraestructura. No se ha identificado un release oficial histórico.
- **V2.0:** consolidación del monitoreo TCP, agente Python, dashboard, Telegram, roles, Docker Compose y actualizaciones mediante WebSocket. Se considera un hito funcional documentado, no un release histórico certificado.
- **v2.1.0:** primera publicación formal de la línea 2.1, ya publicada. Consolida correcciones de seguridad, protección de administradores, mejoras de historial, pruebas deterministas, auditorías de dependencias, integración continua y documentación técnica.

La publicación de `v2.1.0` solo se considera completada cuando existe una etiqueta Git válida y el correspondiente release ha sido publicado en GitHub.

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

### v2.1.0 — Publicada y etiquetada

El 26 de noviembre de 2026 (UTC) se publicó [InfraWatch v2.1.0](https://github.com/Josue-Isai-Sanchez-Santos/infrawatch-monitoring-system/releases/tag/v2.1.0). El tag anotado apunta a `52a5eeb7fe953c2e6b0e92949fa83a10a78589c0`. No volver a moverlo ni reescribirlo.

Las notas verificadas están en [release-notes-v2.1.0.md](release-notes-v2.1.0.md). V1.0 y V2.0 siguen siendo hitos históricos sin tags certificados.

### Preparar v2.2.0 (aún NO publicada)

1. Fusionar por PR las mejoras de Monitoring Control y las actualizaciones selectivas de dependencias.
2. Confirmar que el nuevo worker `monitoring` ejecuta trabajos y que Scheduler no se duplica.
3. Ejecutar PHPUnit con PostgreSQL, pruebas Python, Pint, auditorías Composer/npm y Gitleaks.
4. Probar manualmente eventos Reverb y las acciones Livewire tras actualizar Echo/Pusher.
5. Actualizar CHANGELOG y convertir [notas borrador](release-notes-v2.2.0-draft.md) en notas definitivas.
6. Crear el tag `v2.2.0` **solo después** de aprobar y fusionar los cambios, en un commit exacto de `master`.

```bash
# Ejecutar desde la raíz, solo tras los puntos anteriores.
git switch master
git pull --ff-only origin master
git status -sb
git tag --list 'v2.2.0'
# Si está ausente y los checks del SHA elegido están aprobados:
git tag -a v2.2.0 -m 'InfraWatch Monitoring System v2.2.0'
git push origin v2.2.0
```

No reetiquetes v2.1.0; las correcciones posteriores pertenecen a nuevas versiones.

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
