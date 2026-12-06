<?php
// TODO (UT3): Función con parámetro por defecto ($iva = 0.21) que devuelva el precio con IVA
function calcularPrecioConIVA($precio, $iva = 0.21) {
    return round((float)$precio * (1 + (float)$iva), 2);
}

// TODO (UT3): Función con paso por referencia (&$carrito) para añadir/modificar unidades.
// Debe lanzar una Exception si $cantidad <= 0 o si supera el $stockMax disponible.
function actualizarCarrito(&$carrito, $idProducto, $cantidad, $stockMax) {
    if (!is_numeric($cantidad) || (int)$cantidad <= 0) {
        throw new Exception("La cantidad debe ser un número mayor que 0.");
    }

    $cantidad = (int)$cantidad;
    $cantidadActual = $carrito[$idProducto] ?? 0;
    $nuevaCantidad = $cantidadActual + $cantidad;

    if ($nuevaCantidad > $stockMax) {
        throw new Exception("Stock insuficiente. Máximo disponible: {$stockMax} uds. (en carrito: {$cantidadActual}).");
    }

    $carrito[$idProducto] = $nuevaCantidad;
}

// TODO (UT3): Función que reciba una función callback como argumento para calcular totales o aplicar descuentos
function procesarTotalCarrito($carrito, $catalogo, $callbackDescuento) {
    $total = 0.0;
    foreach ($carrito as $id => $cantidad) {
        if (isset($catalogo[$id])) {
            $precioConIVA = calcularPrecioConIVA($catalogo[$id]['precio']);
            $total += $precioConIVA * (int)$cantidad;
        }
    }

    if (is_callable($callbackDescuento)) {
        $total = $callbackDescuento($total);
    }

    return round($total, 2);
}