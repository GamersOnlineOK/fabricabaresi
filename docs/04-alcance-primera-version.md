# Alcance y decisiones de la primera versión

Fecha: 2026-07-25.

## Decisiones aplicadas

Para construir un circuito operativo verificable se adoptaron estas decisiones
provisorias:

1. El precio se copia al renglón al crear el pedido y queda congelado.
2. La primera versión usa el precio base del producto. Las listas de precios
   quedan preparadas para una migración posterior, pero todavía no forman parte
   de la interfaz.
3. El control de stock de producto terminado es configurable por producto.
4. Los pedidos no pueden volver a un estado anterior desde la interfaz.
5. Los remitos generados son documentos internos, no comprobantes fiscales.

Estas decisiones deben validarse antes de importar datos o usar el sistema en
producción.

## Circuitos incluidos

- Instalación web y creación del primer administrador.
- Inicio y cierre de sesión con permisos por capacidad.
- Alta y consulta de clientes, categorías/mesas, productos, materias primas,
  recetas y usuarios.
- Ajustes de stock mediante movimientos auditables.
- Creación y confirmación de pedidos.
- Liberación transaccional a producción.
- Descuento de materias primas según receta y rendimiento.
- Órdenes separadas por mesa.
- Finalización de producción.
- Entregas parciales con un remito por entrega.
- Confirmación de la carga física al camión.
- Auditoría e informes operativos iniciales.

## Pendiente antes de producción

- Edición y desactivación controlada de catálogos.
- Recuperación de contraseña y administración avanzada de permisos.
- Migración de datos del sistema anterior.
- Listas de precios y vigencias.
- Numeración formal de remitos.
- Pruebas de aceptación con usuarios de cada área.
- Política de copias de seguridad y restauración.
