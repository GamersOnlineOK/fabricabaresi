# Nuevo sistema Fábrica Baresi

Reconstrucción independiente del sistema de pedidos, producción, stock y
entregas de Fábrica Baresi.

## Entorno objetivo

- PHP 8.3 FPM
- MySQL/MariaDB
- Apache/Ferozo
- Sin Composer
- Despliegue mediante ZIP/FTP
- Migraciones ejecutables desde phpMyAdmin

## Estado

El proyecto ya cuenta con una base instalable inicial. El sistema anterior se
usa únicamente como fuente para entender procesos y preparar la futura
migración.

## Instalación

La instalación se realiza desde el navegador, al estilo de PrestaShop:

1. Subir los archivos.
2. Abrir el dominio.
3. Completar requisitos, MySQL, empresa y administrador.
4. El sistema ejecuta las migraciones y bloquea el instalador.

Ver [`README-INSTALACION.md`](README-INSTALACION.md).

Documentación:

- [`docs/01-relevamiento-sistema-actual.md`](docs/01-relevamiento-sistema-actual.md)
- [`docs/02-modelo-funcional-y-datos.md`](docs/02-modelo-funcional-y-datos.md)
- [`docs/03-reglas-de-negocio-validadas.md`](docs/03-reglas-de-negocio-validadas.md)
