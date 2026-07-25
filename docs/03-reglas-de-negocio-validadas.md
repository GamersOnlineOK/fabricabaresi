# Reglas de negocio validadas

Fecha de validación: 2026-07-25.

## Producción y materias primas

La materia prima se descuenta cuando el pedido se envía a elaborar.

La liberación a producción será una transacción:

1. Validar productos y recetas.
2. Calcular todos los consumos.
3. Crear los movimientos de stock.
4. Crear las órdenes de producción.
5. Cambiar el estado del pedido.
6. Registrar historial y auditoría.

Si un paso falla, se revierte toda la operación. Una cancelación posterior
creará movimientos inversos sin borrar el historial.

## Mesas de elaboración

Cada mesa corresponde a una categoría:

| Orden | Categoría / mesa |
|---:|---|
| 1 | EMPANADAS |
| 2 | PIZZERIA |
| 3 | PASTA FROLAS |
| 4 | GALLETITAS Y OTROS |
| 5 | PANADERIA |
| 6 | FACTURAS |
| 7 | TORTAS Y POSTRES |
| 8 | MATERIA PRIMA |
| 9 | PAN DULCE |

Cada producto tendrá una categoría y, por medio de ella, una mesa responsable.

## Entregas parciales

Un pedido puede entregarse parcialmente en diferentes días.

1. Cada entrega será un registro independiente.
2. Cada entrega tendrá sus propios renglones y cantidades.
3. El sistema calculará la cantidad pendiente por renglón.
4. Nunca se podrá entregar más de lo pedido.
5. Cada entrega podrá generar su propio remito.
6. El historial mostrará qué salió, cuándo y quién lo registró.

## Despacho

Un pedido se considera despachado cuando la mercadería se carga físicamente al
camión. Preparar cantidades o generar un remito no equivale a despachar.

La acción “Cargar al camión”:

1. Requerirá permiso de logística.
2. Registrará fecha y hora.
3. Registrará vehículo o recorrido cuando esté disponible.
4. Confirmará las cantidades que efectivamente salen.
5. Cambiará el pedido a `ENTREGA_PARCIAL` o `DESPACHADO`.
6. No podrá ejecutarse dos veces sobre la misma carga.

