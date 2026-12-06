<?php
error_reporting(E_ALL);
session_start();
require_once 'includes/datos.php';
require_once 'includes/funciones.php';

// TODO (UT4): Verificar sesión activa
if (!isset($_SESSION['usuario'])) {
    header('Location: index.php?redirigido=true');
    exit;
}

$alerta = '';
$tipo_alerta = 'alerta-ok';

// TODO (UT3/UT4): Procesar acciones POST:
// 1. Vaciar carrito o eliminar línea
// 2. Confirmar pedido:
//    - Validar token CSRF recibido por POST frente a $_SESSION['token'].
//    - Si no existe o no coincide, mostrar error de seguridad ("Token CSRF inválido o ausente").
//    - Si coincide, descontar el stock en $_SESSION['catalogo'], vaciar $_SESSION['carrito'] y confirmar pedido.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = filter_input(INPUT_POST, 'accion');

    if ($accion === 'vaciar') {
        $_SESSION['carrito'] = [];
        $alerta = 'El carrito ha sido vaciado.';
    } elseif ($accion === 'eliminar') {
        $id_producto = filter_input(INPUT_POST, 'id_producto');
        if ($id_producto && isset($_SESSION['carrito'][$id_producto])) {
            unset($_SESSION['carrito'][$id_producto]);
            $alerta = 'Producto eliminado del carrito.';
        }
    } elseif ($accion === 'confirmar') {
        $token = filter_input(INPUT_POST, 'token');
        if (!$token || !isset($_SESSION['token']) || !hash_equals($_SESSION['token'], $token)) {
            $alerta = 'Token CSRF inválido o ausente.';
            $tipo_alerta = 'alerta-error';
        } elseif (empty($_SESSION['carrito'])) {
            $alerta = 'No hay productos en el carrito para confirmar.';
            $tipo_alerta = 'alerta-error';
        } else {
            try {
                foreach ($_SESSION['carrito'] as $id => $cant) {
                    if (!isset($_SESSION['catalogo'][$id]) || $_SESSION['catalogo'][$id]['stock'] < $cant) {
                        throw new Exception("Stock insuficiente para el producto " . ($_SESSION['catalogo'][$id]['nombre'] ?? $id) . ".");
                    }
                }
                foreach ($_SESSION['carrito'] as $id => $cant) {
                    $_SESSION['catalogo'][$id]['stock'] -= $cant;
                }
                $_SESSION['carrito'] = [];
                $alerta = 'Pedido confirmado y pagado correctamente. ¡Gracias por tu compra!';
            } catch (Exception $e) {
                $alerta = $e->getMessage();
                $tipo_alerta = 'alerta-error';
            } finally {
                // Asegurar estructura válida del carrito
                if (!isset($_SESSION['carrito'])) {
                    $_SESSION['carrito'] = [];
                }
            }
        }
    }
}

require_once 'includes/cabecera.php';
?>
<div class="contenedor">
    <h1>Resumen del Carrito</h1>

    <?php if ($alerta): ?>
        <div class="alerta <?php echo $tipo_alerta; ?>"><?php echo $alerta; ?></div>
    <?php endif; ?>

    <table>
        <thead>
            <tr>
                <th>Producto</th>
                <th>Precio Unit. (IVA)</th>
                <th>Cantidad</th>
                <th>Subtotal</th>
                <th>Acciones</th>
            </tr>
        </thead>
        <tbody>
            <?php
            // TODO (UT3): Recorrer $_SESSION['carrito'] y mostrar las filas de productos.
            // Si está vacío, mostrar una fila indicando que no hay productos.
            if (empty($_SESSION['carrito'])):
            ?>
                <tr>
                    <td colspan="5">No hay productos en el carrito.</td>
                </tr>
            <?php else:
                foreach ($_SESSION['carrito'] as $id => $cantidad):
                    if (!isset($_SESSION['catalogo'][$id])) continue;
                    $prod = $_SESSION['catalogo'][$id];
                    $precioIVA = calcularPrecioConIVA($prod['precio']);
                    $subtotal = $precioIVA * $cantidad;
            ?>
                <tr>
                    <td><?php echo htmlspecialchars($prod['nombre']); ?></td>
                    <td><?php echo number_format($precioIVA, 2, ',', '.'); ?> €</td>
                    <td><?php echo (int)$cantidad; ?></td>
                    <td><?php echo number_format($subtotal, 2, ',', '.'); ?> €</td>
                    <td>
                        <form method="POST" action="carrito.php" style="margin:0;">
                            <input type="hidden" name="accion" value="eliminar">
                            <input type="hidden" name="id_producto" value="<?php echo htmlspecialchars($id); ?>">
                            <button type="submit" class="btn btn-danger">Eliminar</button>
                        </form>
                    </td>
                </tr>
            <?php
                endforeach;
            endif;
            ?>
        </tbody>
    </table>

    <!-- TODO (UT3): Mostrar el total calculado usando procesarTotalCarrito() -->
    <?php
    $totalSinDto = procesarTotalCarrito($_SESSION['carrito'], $_SESSION['catalogo'], fn($t) => $t);
    $totalFinal = procesarTotalCarrito($_SESSION['carrito'], $_SESSION['catalogo'], function($total) {
        return $total > 500 ? $total * 0.90 : $total;
    });
    ?>
    <h3>
        Total Pedido: <?php echo number_format($totalFinal, 2, ',', '.'); ?> €
        <?php if ($totalSinDto > 500): ?>
            <small>(10% dto. aplicado sobre <?php echo number_format($totalSinDto, 2, ',', '.'); ?> €)</small>
        <?php endif; ?>
    </h3>

    <div style="display: flex; gap: 1rem; margin-top: 1.5rem; align-items: center;">
        <!-- Formulario protegido con Token CSRF (UT4) -->
        <form method="POST" action="carrito.php" style="margin: 0;">
            <input type="hidden" name="accion" value="confirmar">
            <!-- TODO (UT4): Inyectar aquí el campo hidden 'token' con el valor de $_SESSION['token'] -->
            <input type="hidden" name="token" value="<?php echo htmlspecialchars($_SESSION['token'] ?? ''); ?>">
            <button type="submit" class="btn btn-primary">Confirmar y Pagar Pedido</button>
        </form>

        <form method="POST" action="carrito.php" style="margin: 0;">
            <input type="hidden" name="accion" value="vaciar">
            <button type="submit" class="btn btn-danger">Vaciar Carrito</button>
        </form>
    </div>
</div>
</body>
</html>