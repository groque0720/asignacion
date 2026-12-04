<?php

// Ficha de usado (usado.php): campos sueltos que ciertos usuarios cargan por
// guardar_usado_parcial.php, que actualiza SÓLO esas columnas. Cuando guardan
// así, el resto de la ficha les queda deshabilitado (js/form_usados.js).
// Es un permiso ADICIONAL: lo que su perfil ya les permitía no cambia (p. ej.
// Gutierrez, asesor gerente, sigue pudiendo Reservar una unidad libre; en esa
// ficha la Cancelación viaja con el guardado completo).
// Para sumar a alguien, agregarlo acá.
//
// 14 / 96 = Ariel Gutierrez (una cuenta por sucursal: SP / VA) -> Cancelación
// 166     = Rubén Villanueva (gestoría)                       -> Entrega y Nro Remito

function usados_campos_parciales($id_usuario) {
	$mapa = array(
		14  => array('fecha_cancelacion'),
		96  => array('fecha_cancelacion'),
		166 => array('fec_entrega', 'nro_remito'),
	);
	$id = (int)$id_usuario;
	return isset($mapa[$id]) ? $mapa[$id] : array();
}

// Usuarios que en usados guardan SÓLO por guardar_usado_parcial.php:
// guardar_usado.php (que pisa la ficha entera) los rechaza.
function usados_solo_parcial($id_usuario) {
	return in_array((int)$id_usuario, array(166), true);
}
