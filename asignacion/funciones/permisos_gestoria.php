<?php

// Usuarios que en la ficha de unidad (unidad.php) SÓLO pueden cargar los datos de
// gestoría: Entrega, Nro Remito, Fec. Insc y Patente. El resto de la ficha les
// queda deshabilitado (js/unidad.js) y guardan por guardar_unidad_gestoria.php,
// que actualiza únicamente esas columnas. guardar_unidad.php (que pisa la ficha
// entera) los rechaza. Para sumar a alguien, agregarlo acá.
//
// 166 = Rubén Villanueva (gestoría)

function es_solo_gestoria($id_usuario) {
	return in_array((int)$id_usuario, array(166), true);
}
