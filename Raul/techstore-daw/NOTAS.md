# Verificación Técnica

1. En carrito.php línea 58, dentro del bucle de comprobación previa. Al lanzar la excepción antes del bucle de descuento, el flujo salta al bloque catch y evita que se modifique $_SESSION['catalogo'] o se vacíe $_SESSION['carrito'].

2. En includes/funciones.php línea 41, el paso por referencia permite que la función devuelva el importe total del envío y, a la vez, actualice en la línea 52 la variable externa $tarifaAplicada con la tarifa por unidad (3.50 o 7.00). Si se eliminara el &, el parámetro se pasaría por valor, la asignación sería local a la función y la variable del código llamante conservaría su valor inicial (0.0).
