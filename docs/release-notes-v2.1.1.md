# InfraWatch Monitoring System v2.1.1

## Resumen

InfraWatch v2.1.1 es una versión PATCH de mantenimiento y seguridad
centrada en la actualización de dependencias Symfony.

No introduce nuevas funcionalidades, migraciones de base de datos
ni modificaciones de la API pública.

## Actualizaciones de dependencias

| Paquete | Versión anterior | Versión nueva |
|---|---|---|
| symfony/html-sanitizer | 7.4.23 | 7.4.25 |
| symfony/http-foundation | 8.1.11 | 8.2.0 |
| symfony/http-kernel | 8.1.11 | 8.1.13 |
| symfony/mailer | 8.1.10 | 8.1.12 |
| symfony/routing | 8.1.11 | 8.1.12 |
| symfony/polyfill-deepclone | No instalado | 1.43.2 |

Symfony Polyfill Deepclone se incorpora como dependencia transitiva.

Las restricciones directas de composer.json permanecen sin cambios.

## Validación técnica

Las comprobaciones se realizaron en entornos Docker independientes
del entorno principal de desarrollo.

| Comprobación | Resultado |
|---|---|
| PHP | 8.4.28 |
| PostgreSQL | 16.14 |
| PHPUnit | 12.5.30 |
| Pruebas PHP | 82 aprobadas |
| Aserciones | 606 correctas |
| Pruebas específicas de acceso | 6 aprobadas |
| Aserciones de acceso | 17 correctas |
| Laravel Pint | 116 archivos aprobados |
| Migraciones existentes | 12 ejecutadas |
| Composer Audit | Sin vulnerabilidades reportadas |
| NPM Audit | Sin vulnerabilidades reportadas |
| Compilación Vite | Correcta |
| Código de salida PHPUnit | 0 |

Las pruebas específicas de acceso forman parte de las 82 pruebas
de la suite completa y no representan pruebas adicionales.

## Validación HTTP

| Ruta | Código esperado | Código obtenido |
|---|---|---|
| / | 200 | 200 |
| /up | 200 | 200 |
| /admin | 302 | 302 |
| /admin/login | 200 | 200 |

Se verificó la redirección de usuarios no autenticados hacia
el formulario de inicio de sesión.

## Actualización desde v2.1.0

Antes de actualizar una instalación existente:

1. Realizar un respaldo de la base de datos.
2. Conservar la configuración del entorno.
3. Conservar la clave APP_KEY existente.
4. Conservar las credenciales de servicios y tokens de agentes.
5. Instalar las dependencias desde composer.lock.
6. Reiniciar los procesos PHP y trabajadores correspondientes.
7. Verificar el funcionamiento del sistema.

Esta versión no incorpora nuevas migraciones.

No ejecutar migrate:fresh ni eliminar volúmenes persistentes
como parte del procedimiento de actualización.

## Alcance y limitaciones

La validación local no sustituye una auditoría integral de
seguridad ni garantiza la ausencia absoluta de vulnerabilidades.

No se realizó una prueba integral de WebSockets en producción.

El entorno Docker incluido continúa orientado a desarrollo.

Las nuevas funcionalidades de monitoreo y las actualizaciones
de dependencias de mayor alcance permanecen en la hoja de ruta
de InfraWatch v2.2.0.

## Referencias

- [Symfony Security](https://symfony.com/security)
- [Composer CLI](https://getcomposer.org/doc/03-cli.md)
- [Laravel Testing](https://laravel.com/docs/13.x/testing)
- [PHPUnit](https://docs.phpunit.de/en/12.5/)
- [Docker Compose](https://docs.docker.com/compose/)
- [Política de seguridad](../SECURITY.md)
- [Historial de cambios](../CHANGELOG.md)
