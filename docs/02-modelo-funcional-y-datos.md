# Modelo funcional y de datos propuesto

Estado: diseño inicial con reglas centrales validadas.

## Principios

1. Un pedido no es una venta.
2. Un renglón de pedido conserva nombre, código y precio históricos.
3. Producción tiene estados propios, separados del estado comercial del pedido.
4. El stock cambia exclusivamente mediante movimientos auditables.
5. Una entrega puede contener una parte del pedido.
6. Un remito representa una entrega concreta, no el pedido completo.
7. Toda operación crítica se ejecuta dentro de una transacción.
8. Ningún informe puede modificar datos.
9. Los registros utilizados no se eliminan físicamente; se desactivan.
10. Toda transición importante queda registrada con usuario, fecha y motivo.

## Áreas del sistema

### Administración

- Usuarios.
- Roles.
- Permisos.
- Configuración general.
- Auditoría.

### Comercial

- Clientes.
- Direcciones de entrega.
- Listas de precios.
- Productos.
- Pedidos.
- Historial de estados.

### Abastecimiento

- Proveedores.
- Materias primas.
- Ingresos y ajustes de stock.

### Producción

- Sectores de producción.
- Recetas y versiones.
- Órdenes de producción.
- Consumo de materias primas.
- Producción terminada.

### Logística

- Entregas.
- Entregas parciales.
- Remitos.
- Rutas y observaciones.

### Informes

- Pedidos por período, cliente y estado.
- Producción pendiente y terminada.
- Consumo de materias primas.
- Stock y movimientos.
- Productos y cantidades vendidos.
- Entregas pendientes y realizadas.

## Estados del pedido

Los estados propuestos son:

| Código | Estado | Significado |
|---|---|---|
| `BORRADOR` | Borrador | El cliente o un operador todavía lo está armando. |
| `RECIBIDO` | Recibido | Fue confirmado y está pendiente de revisión. |
| `CONFIRMADO` | Confirmado | Fue revisado y aceptado para producir. |
| `EN_PRODUCCION` | En producción | Tiene órdenes de producción iniciadas. |
| `LISTO` | Listo | Todos los ítems requeridos están disponibles. |
| `ENTREGA_PARCIAL` | Entrega parcial | Una parte ya fue despachada. |
| `DESPACHADO` | Despachado | Todo el pedido salió de fábrica. |
| `CANCELADO` | Cancelado | No continuará su procesamiento. |

Las transiciones se validarán en un único servicio. Una pantalla no podrá
asignar números de estado directamente.

## Estados de producción

| Código | Estado |
|---|---|
| `PENDIENTE` | Pendiente |
| `EN_PROCESO` | En proceso |
| `PAUSADA` | Pausada |
| `TERMINADA` | Terminada |
| `CANCELADA` | Cancelada |

El estado de una orden de producción no reemplaza el estado del pedido.

## Modelo relacional

### Identidad y acceso

#### `usuarios`

- `id`
- `nombre`
- `email`
- `password_hash`
- `activo`
- `ultimo_acceso`
- marcas de tiempo

#### `roles`

- `id`
- `nombre`
- `descripcion`

#### `permisos`

- `id`
- `codigo`
- `descripcion`

#### `usuario_roles`

- `usuario_id`
- `rol_id`

#### `rol_permisos`

- `rol_id`
- `permiso_id`

### Clientes y precios

#### `clientes`

- `id`
- `codigo`
- `razon_social`
- `nombre_fantasia`
- `email`
- `telefono`
- `condicion_pago`
- `lista_precio_id`
- `activo`
- marcas de tiempo

#### `cliente_direcciones`

- `id`
- `cliente_id`
- `etiqueta`
- `direccion`
- `localidad`
- `provincia`
- `codigo_postal`
- `indicaciones`
- `es_principal`

#### `listas_precio`

- `id`
- `nombre`
- `moneda`
- `activo`

#### `lista_precio_items`

- `lista_precio_id`
- `producto_id`
- `precio`
- `vigente_desde`
- `vigente_hasta`

### Catálogo

#### `categorias`

Clasificación comercial y mesa o sector responsable de la elaboración.

Categorías iniciales confirmadas:

1. EMPANADAS.
2. PIZZERIA.
3. PASTA FROLAS.
4. GALLETITAS Y OTROS.
5. PANADERIA.
6. FACTURAS.
7. TORTAS Y POSTRES.
8. MATERIA PRIMA.
9. PAN DULCE.

#### `sectores_produccion`

Área física o lógica que el sistema anterior denomina “mesa”. Cada sector se
vincula con una categoría.

- `id`
- `categoria_id`
- `nombre`
- `orden_visual`
- `activo`

#### `productos`

- `id`
- `sku`
- `nombre`
- `descripcion`
- `categoria_id`
- `sector_produccion_id`
- `unidad_venta`
- `controla_stock`
- `precio_base`
- `activo`
- marcas de tiempo

### Materias primas y recetas

#### `materias_primas`

- `id`
- `codigo`
- `nombre`
- `unidad_medida`
- `stock_actual`
- `stock_minimo`
- `activo`

`stock_actual` es una ayuda de lectura. La fuente auditable serán los
movimientos.

#### `recetas`

- `id`
- `producto_id`
- `version`
- `rendimiento`
- `unidad_rendimiento`
- `vigente`
- marcas de tiempo

Una receta usada en producción no se modifica: se crea una nueva versión.

#### `receta_items`

- `id`
- `receta_id`
- `materia_prima_id`
- `cantidad`
- `merma_porcentaje`

### Pedidos

#### `pedidos`

- `id`
- `codigo`
- `cliente_id`
- `direccion_entrega_id`
- `estado`
- `origen`
- `fecha_pedido`
- `fecha_solicitada`
- `nota_cliente`
- `nota_interna`
- `subtotal`
- `total`
- `creado_por`
- marcas de tiempo

Valores de `origen` previstos:

- `PORTAL`
- `INTERNO`
- `IMPORTACION`

#### `pedido_items`

- `id`
- `pedido_id`
- `producto_id`
- `sku`
- `descripcion`
- `cantidad`
- `precio_unitario`
- `subtotal`
- `cantidad_producida`
- `cantidad_despachada`

SKU, descripción y precio se copian al confirmar para conservar el histórico.

#### `pedido_historial_estados`

- `id`
- `pedido_id`
- `estado_anterior`
- `estado_nuevo`
- `usuario_id`
- `motivo`
- `fecha`

### Producción

#### `ordenes_produccion`

- `id`
- `codigo`
- `pedido_id`
- `sector_id`
- `estado`
- `prioridad`
- `fecha_planificada`
- `iniciada_en`
- `finalizada_en`
- `creada_por`

Puede existir una orden por sector y pedido, con varios ítems.

#### `orden_produccion_items`

- `id`
- `orden_produccion_id`
- `pedido_item_id`
- `producto_id`
- `receta_id`
- `cantidad_planificada`
- `cantidad_producida`
- `estado`
- `observaciones`

#### `consumos_produccion`

- `id`
- `orden_produccion_item_id`
- `materia_prima_id`
- `cantidad_teorica`
- `cantidad_real`
- `movimiento_stock_id`

Permite comparar receta teórica con consumo real.

### Stock

#### `depositos`

- `id`
- `nombre`
- `tipo`
- `activo`

#### `movimientos_stock`

- `id`
- `deposito_id`
- `tipo_item`
- `producto_id`
- `materia_prima_id`
- `tipo_movimiento`
- `cantidad`
- `referencia_tipo`
- `referencia_id`
- `observacion`
- `usuario_id`
- `fecha`

Tipos de movimiento previstos:

- `INGRESO`
- `CONSUMO_PRODUCCION`
- `PRODUCCION_TERMINADA`
- `DESPACHO`
- `AJUSTE_POSITIVO`
- `AJUSTE_NEGATIVO`
- `ANULACION`

No se actualiza stock sin crear un movimiento.

### Proveedores y compras

#### `proveedores`

- `id`
- `razon_social`
- `contacto`
- `email`
- `telefono`
- `direccion`
- `activo`

#### `ingresos_stock`

- `id`
- `proveedor_id`
- `numero_comprobante`
- `fecha`
- `observacion`
- `usuario_id`

#### `ingreso_stock_items`

- `id`
- `ingreso_stock_id`
- `materia_prima_id`
- `cantidad`
- `costo_unitario`
- `movimiento_stock_id`

### Entregas y remitos

#### `entregas`

- `id`
- `codigo`
- `pedido_id`
- `direccion_entrega_id`
- `estado`
- `fecha_programada`
- `fecha_salida`
- `fecha_entrega`
- `transportista`
- `observaciones`
- `creada_por`

#### `entrega_items`

- `id`
- `entrega_id`
- `pedido_item_id`
- `cantidad`

La suma de las entregas no puede superar la cantidad pedida.

#### `remitos`

- `id`
- `numero`
- `entrega_id`
- `fecha`
- `anulado`
- `archivo_generado`
- `creado_por`

Un remito queda congelado después de emitirse. Una corrección genera anulación
y un nuevo documento.

### Auditoría

#### `auditoria`

- `id`
- `usuario_id`
- `accion`
- `entidad`
- `entidad_id`
- `datos_anteriores`
- `datos_nuevos`
- `ip`
- `fecha`

## Reglas transaccionales

### Confirmar pedido

En una transacción:

1. Validar cliente, productos y cantidades.
2. Obtener precios vigentes.
3. Copiar datos históricos a los renglones.
4. Calcular totales.
5. Cambiar a `RECIBIDO`.
6. Registrar historial y auditoría.

### Liberar a producción

En una transacción:

1. Validar que el pedido esté confirmado.
2. Resolver receta vigente por producto.
3. Crear órdenes agrupadas por sector.
4. Crear consumos teóricos.
5. Cambiar pedido a `EN_PRODUCCION`.
6. Registrar historial.

La materia prima se descuenta en esta operación, al liberar el pedido para
elaboración. Cada descuento crea un movimiento `CONSUMO_PRODUCCION`.

Si luego la orden se cancela o se corrige, no se elimina el movimiento: se crea
un movimiento inverso de anulación o ajuste.

### Terminar producción

En una transacción:

1. Registrar cantidad producida.
2. Registrar consumo real.
3. Crear movimientos de stock.
4. Completar el ítem.
5. Si todos los ítems están completos, cambiar el pedido a `LISTO`.

### Confirmar entrega

En una transacción:

1. Validar cantidades pendientes.
2. Crear entrega e ítems.
3. Registrar salida de stock terminado cuando corresponda.
4. Emitir el documento de entrega o remito.
5. Mantener el pedido en `LISTO` o `ENTREGA_PARCIAL` mientras la mercadería no
   haya sido cargada.
6. Cambiar a `DESPACHADO` al confirmar la carga física en el camión.

Una entrega parcial puede completarse en uno o más días. Cada salida tendrá su
propia fecha, cantidades, usuario responsable y documento.

## Decisiones confirmadas

- La materia prima se descuenta al enviar el pedido a elaborar.
- Cada mesa corresponde a una categoría de producción.
- Se admiten entregas parciales en diferentes días.
- El pedido se considera despachado al cargarlo físicamente en el camión.

## Decisiones pendientes

- Control de stock de producto terminado.
- Reglas y vigencia de listas de precios.
- Posibilidad y consecuencias de devolver un pedido a un estado anterior.
- Alcance fiscal o interno de facturas y remitos.
