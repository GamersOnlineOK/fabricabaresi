# Instalación en Ferozo

1. Crear una base MySQL y un usuario desde Ferozo.
2. Asignar el usuario a la base con todos los permisos.
3. Subir y extraer el ZIP en el directorio del dominio de prueba.
4. Verificar que `config` y `storage` tengan permiso de escritura.
5. Abrir el dominio en el navegador.
6. Completar el asistente.
7. Al finalizar, comprobar que existe `storage/installed.lock`.

No es necesario importar SQL manualmente ni utilizar Composer o SSH.

## Entorno local reproducible

Requiere Docker Desktop con Docker Compose.

1. Ejecutar `docker compose up --build`.
2. Abrir `http://localhost:8080`.
3. Usar estos datos de base:
   - servidor: `db`
   - puerto: `3306`
   - base: `baresi`
   - usuario: `baresi`
   - contraseña: `baresi_local`

Para reiniciar completamente el entorno local se puede ejecutar
`docker compose down -v`. Esta acción elimina únicamente la base creada por
Docker en este proyecto.

