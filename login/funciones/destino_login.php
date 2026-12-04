<?php

// Destino post-login según el usuario (dashboard / idperfil).
//
// va_al_dashboard() es la ÚNICA lista de usuarios que van al dashboard: la usan
// login/validarusuario.php (login normal) y destino_login() (cambiar_clave.php,
// al terminar el cambio de clave forzado). Para sumar un usuario, agregarlo acá.
//
// La tabla idperfil -> URL de destino_login() sigue duplicada en el bloque de
// redirección de validarusuario.php: si se agrega un perfil allá, agregarlo acá.

// ¿El usuario va al dashboard contable, sin importar el perfil?
function va_al_dashboard($campo) {
	$usuariosDashboard = [
		11, 13, 14, 15, 16, 28, 31, 36, 37, 41,
		45, 47, 51, 56, 57, 59, 65, 66, 68, 71,
		72, 79, 82, 83, 87, 89, 91, 93, 94, 96, 101, 102,
		104, 106, 111, 116, 117, 119, 120, 121, 124, 125,
		132, 135, 136, 138, 139, 144, 146, 147, 163, 166, 167,
	];

	return in_array((int)$campo['idusuario'], $usuariosDashboard, true) || $campo['id_negocio'] == 2;
}

function destino_login($campo) {

	if (va_al_dashboard($campo)) {
		return "../dashboard/index.php";
	}

	$map = [
		1  => "../ventas/_admin/admin.php",
		2  => "../ventas/web/administracion.php",
		3  => "../ventas/web/notificaciones_panel.php",
		7  => "../gestoria/index.php",
		8  => "../ventas/web/pagos_clientes.php",
		9  => "../ventas/web/control_pagos_clientes.php",
		10 => "../ventas/web/control_pagos_clientes.php",
		11 => "../ventas/web/creditos.php",
		12 => "../ventas/web/remesas.php",
		13 => "../ventas/_admin/precios_admin.php",
		14 => "../ventas/web/control_reservas.php",
		15 => "../ventas/web/reportes.php",
		17 => "../ventas/web/control_pagos_clientes.php",
		18 => "../ventas/web/noticias.php",
		19 => "../ventas/web/recursos_dyv_toyota.php",
		20 => "../ventas/web/recepcion.php",
		22 => "../asignacion",
		24 => "../asignacion",
		5  => "../asignacion",
	];

	$p = (int)$campo['idperfil'];
	return isset($map[$p]) ? $map[$p] : "../asignacion";
}
