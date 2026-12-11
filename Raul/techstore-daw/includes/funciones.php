<?php
// TODO (UT3): Función con parámetro por defecto ($iva = 0.21) que devuelva el precio con IVA
function calcularPrecioConIVA($precio, $iva = 0.21) {
    return round((float)$precio * (1 + $iva), 2);
}

// TODO (UT3): Función con paso por referencia (&$carrito) para añadir/modificar unidades.
// Debe lanzar una Exception si $cantidad <= 0 o si supera el $stockMax disponible.
function actualizarCarrito(&$carrito, $idProducto, $cantidad, $stockMax) {
    if ($cantidad === false || $cantidad === null || $cantidad <= 0) {
        throw new Exception("La cantidad debe ser un número entero mayor que 0.");
    }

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
            $precioIVA = calcularPrecioConIVA($catalogo[$id]['precio']);
            $total += $precioIVA * $cantidad;
        }
    }

    if (is_callable($callbackDescuento)) {
        $total = $callbackDescuento($total);
    }

    return round($total, 2);
}

function calcularGastosEnvio(array $carrito, float $totalProductos, string $tipoEnvio = 'estandar', float &$tarifaAplicada = 0.0): float {
    if (empty($carrito)) {
        return 0.0;
    }

    $tarifas = [
        'estandar' => ['precio' => 3.50, 'minimo_gratis' => 400.0],
        'urgente'  => ['precio' => 7.00, 'minimo_gratis' => 800.0],
    ];

    $config = $tarifas[$tipoEnvio] ?? $tarifas['estandar'];
    $tarifaAplicada = $config['precio'];

    if ($totalProductos >= $config['minimo_gratis']) {
        return 0.0;
    }

    return array_sum($carrito) * $tarifaAplicada;
}