# Relevamiento del sistema actual

Estado: borrador técnico pendiente de validación con el usuario.

## Alcance observado

El sistema activo es una aplicación PHP monolítica conectada a la base
`fbaresi_stock_v`. WordPress/WooCommerce actúa como canal externo de toma de
pedidos. El sistema PHP administra el circuito interno.

Módulos visibles en el menú activo:

1. Pedidos.
2. Órdenes a elaborar.
3. Órdenes elaboradas.
4. Pedidos terminados.
5. Productos.
6. Imágenes.
7. Informes por cliente, producto y categoría/mesa.
8. Categorías.
9. Clientes.
10. Proveedores.
11. Recetas.
12. Materias primas.
13. Ventas.
14. Informes diarios, mensuales y por fecha.

## Flujo central confirmado

### 1. Ingreso del pedido

Un pedido puede llegar desde WooCommerce o ser cargado manualmente.

Datos principales:

- Cabecera: tabla `pedido`.
- Renglones: tabla `sales`.
- Cliente: tabla `clientes`.
- Producto: tabla `products`.
- Relación cabecera/renglones: `pedido.codigo = sales.id_orden_pedido`.

Estado inicial de `pedido`: `1` (`RECIBIDO`).

La pantalla `pedidos.php` muestra actualmente sólo pedidos desde el día
anterior y filtra por estado.

### 2. Revisión del pedido

`detalle_pedido.php` consulta los renglones mediante el código del pedido.

Permite:

- Consultar producto, cantidad, fecha y categoría.
- Editar un renglón.
- Enviar el pedido a elaboración.

### 3. Envío a elaboración

La confirmación llama a `generaOrden.php`.

Por cada renglón de `sales`:

1. Busca el producto.
2. Busca las recetas relacionadas.
3. Busca las materias primas por código.
4. Descuenta la cantidad calculada de `materias_primas.quantity`.
5. Crea un renglón en `orden_elaborado`.

Después cambia el pedido a estado `3`.

Observación: el descuento y la creación de órdenes no están protegidos por una
transacción. Un error intermedio puede dejar stock descontado y órdenes
incompletas.

### 4. Producción

`detalle_orden_elaboracion.php` muestra órdenes recientes de
`orden_elaborado`, agrupables visualmente por pedido y categoría o “mesa”.

Estados observados para un ítem:

- `1`: en proceso.
- `2`: ítem listo.
- `3`: ítem listo y pedido completado.

`actualizar_orden.php` marca los ítems seleccionados como listos. Luego revisa
todos los ítems del pedido:

- Si queda alguno sin terminar, el pedido continúa en producción.
- Si todos están listos, marca todos los renglones como `3`.
- Cambia `pedido.estado` a `2`.

### 5. Pedido terminado

La tabla `estado_pedidos` define:

- `1`: RECIBIDO.
- `2`: EN PROCESO.
- `3`: TERMINADO.
- `4`: DESPACHADO.

Sin embargo, el código actual usa esos valores de forma inconsistente:

- `generaOrden.php` asigna estado `3` al enviar a producción.
- `actualizar_orden.php` asigna estado `2` cuando la producción termina.
- Algunas pantallas interpretan cualquier estado distinto de `1` como
  “Despachado”.

El sistema nuevo debe usar una máquina de estados única y explícita.

### 6. Preparación de entrega

`gestionEntrega.php` copia cada renglón de `sales` a la tabla `entragas`.

Cada renglón registra:

- Cantidad original.
- Cantidad pendiente.
- Cantidad a entregar.
- Pedido.
- Producto.
- Operación o renglón de venta.

La creación intenta evitar duplicados comprobando previamente
`id_operacion`.

### 7. Entregas parciales

`detalle_entrega.php` permite modificar la cantidad a entregar por producto.
Después resta `a_entregar` de `pendiente`.

También permite generar:

- Comprobante de entrega.
- Remito.
- Notas del pedido.

Riesgo actual: una actualización repetida puede volver a restar cantidades y
no existe un documento histórico normalizado para cada entrega parcial.

## Catálogos maestros

### Clientes

`clientes` guarda nombre, apellido, empresa, correo, teléfono, localidad,
dirección y condición de pago.

### Productos

`products` guarda nombre, código/SKU, cantidad, precios, categoría, ubicación,
imagen, receta y fecha.

### Categorías

`categories` también funciona como sector o “mesa” de producción.

### Materias primas

`materias_primas` mantiene código, descripción, cantidad y unidad de medida.

### Recetas

`recetas` vincula productos con códigos de materias primas y cantidades
necesarias.

### Proveedores

Existe administración básica de proveedores. Su relación con compras y
entradas de stock todavía no está confirmada.

## Informes observados

- Pedidos por cliente y rango de fechas.
- Ventas de un producto por cliente y fecha.
- Ventas por categoría/mesa, cliente y fecha.
- Ventas diarias.
- Ventas mensuales.
- Ventas por rango de fechas.
- Estadísticas generales.
- PDFs de ruta, factura, remito, entrega y notas.

## Roles actuales

El sistema tiene tres niveles numéricos. Los permisos observados no son
consistentes entre pantallas:

- Nivel requerido `1`: clientes, proveedores y estadísticas.
- Nivel requerido `2`: materias primas.
- Nivel requerido `3`: pedidos y entregas.

Algunas pantallas críticas de producción tienen la comprobación de permisos
comentada.

El sistema nuevo tendrá permisos por capacidad, no números implícitos.

## Problemas que no deben migrarse

1. Consultas SQL construidas con datos recibidos por URL o formulario.
2. Cambios de varias tablas sin transacciones.
3. Estados contradictorios entre pedidos y producción.
4. Contraseñas antiguas con hashes débiles.
5. Acciones críticas mediante GET o AJAX sin CSRF.
6. Código JavaScript de negocio dentro del encabezado global.
7. Archivos duplicados usados como control de versiones.
8. Mezcla entre venta, renglón de pedido y movimiento de stock.
9. Entregas parciales sin historial documental normalizado.
10. Informes que modifican datos al abrirse.
11. Fechas y zona horaria inconsistentes.
12. Falta de auditoría de cambios.

## Modelo conceptual propuesto

Entidades principales para el sistema nuevo:

- usuarios
- roles
- permisos
- clientes
- direcciones_cliente
- proveedores
- categorias
- productos
- listas_precio
- precios_producto
- materias_primas
- recetas
- receta_items
- pedidos
- pedido_items
- estados_pedido
- historial_estados
- ordenes_produccion
- orden_produccion_items
- movimientos_stock
- entregas
- entrega_items
- remitos
- auditoria

## Reglas validadas

1. La materia prima se descuenta cuando el pedido se envía a elaborar.
2. Cada “mesa” corresponde a una categoría de producción.
3. Se permiten entregas parciales del mismo pedido en diferentes días.
4. Un pedido se considera despachado cuando se carga físicamente al camión.

Mesas o categorías informadas:

1. EMPANADAS.
2. PIZZERIA.
3. PASTA FROLAS.
4. GALLETITAS Y OTROS.
5. PANADERIA.
6. FACTURAS.
7. TORTAS Y POSTRES.
8. MATERIA PRIMA.
9. PAN DULCE.

## Preguntas todavía pendientes

1. ¿Un pedido puede volver de producción a recibido?
2. ¿El precio queda congelado al confirmar el pedido?
3. ¿Existen listas de precios diferentes por cliente?
4. ¿Se controla stock de producto terminado o sólo materias primas?
5. ¿Las facturas generadas por el sistema tienen valor fiscal o son
   comprobantes internos?
6. ¿Qué usuarios reales utilizan cada pantalla?
