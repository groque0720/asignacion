<?php

// Comunicación con el panel de la página web (panelweb): avisa altas, cambios y
// bajas de usados. La usan enviar_api_usados.php y unidad_borrar_usado.php.
//
// Para probar contra un panel local: variable de entorno PANEL_USADOS_URL.

function panel_usados_url() {
	$url = getenv('PANEL_USADOS_URL');
	return $url ? $url : 'https://panelweb.derkayvargas.com/api/usados/webhook/update-usado';
}

// Datos de una baja. Va SIN id_estado a propósito: el panel ignora los avisos con
// estado 2 a 5, y con estado 1 volvería a crear una unidad que ya no tiene.
function panel_usados_datos_baja($unidad) {
	return array(
		'dominio'   => trim($unidad['dominio']),
		'interno'   => trim($unidad['interno']),
		'entregado' => 1,
		'borrar'    => 1
	);
}

// Datos de alta / modificación, tal como quedaron guardados en la base.
function panel_usados_datos($unidad) {
	return array(
		'dominio'               => trim($unidad['dominio']),
		'interno'               => trim($unidad['interno']),
		'precio_venta'          => floatval($unidad['precio_venta']),
		'vehiculo'              => trim($unidad['vehiculo']),
		'año'                   => intval($unidad['año']),
		'km'                    => intval($unidad['km']),
		'color'                 => intval($unidad['color']),
		'id_estado_certificado' => intval($unidad['id_estado_certificado']),
		'estado_reserva'        => intval($unidad['estado_reserva']),
		'entregado'             => 0,
		'id_estado'             => intval($unidad['id_estado'])
	);
}

// Lista de datos que faltan para poder publicar la unidad (vacía = está completa).
function panel_usados_faltantes($unidad) {
	$faltan = array();
	if (trim($unidad['dominio']) == '')     { $faltan[] = 'dominio'; }
	if (intval($unidad['interno']) <= 0)    { $faltan[] = 'interno'; }
	if (trim($unidad['vehiculo']) == '')    { $faltan[] = 'vehículo'; }
	if (intval($unidad['año']) <= 0)        { $faltan[] = 'año'; }
	if (intval($unidad['color']) <= 0)      { $faltan[] = 'color'; }
	return $faltan;
}

// Envía los datos al panel. Devuelve array('success' => bool, 'message' => texto).
// Usa file_get_contents porque el servidor no tiene curl. Cada envío queda en el
// log de errores de PHP con el prefijo [usados-panel].
function panel_usados_enviar($datos) {
	$json = json_encode($datos);
	$contexto = stream_context_create(array(
		'http' => array(
			'method'        => 'POST',
			'header'        => "Content-Type: application/json\r\nAccept: application/json\r\nContent-Length: " . strlen($json),
			'content'       => $json,
			'timeout'       => 15,
			'ignore_errors' => true // para poder leer la respuesta de un error HTTP
		)
	));

	$respuesta = @file_get_contents(panel_usados_url(), false, $contexto);

	$estado = 0;
	if ($respuesta !== false && isset($http_response_header[0]) && preg_match('{HTTP/\S*\s(\d{3})}', $http_response_header[0], $m)) {
		$estado = (int)$m[1];
	}

	$ok = ($estado >= 200 && $estado < 300);

	if ($ok) {
		$cuerpo  = json_decode($respuesta, true);
		$mensaje = isset($cuerpo['message']) ? $cuerpo['message'] : 'Sin cambios en el panel';
	} elseif ($estado == 0) {
		$mensaje = 'No se pudo conectar con el panel de la página web';
	} else {
		$mensaje = 'El panel de la página web respondió con error ' . $estado;
	}

	error_log('[usados-panel] interno ' . $datos['interno'] . ' dominio ' . $datos['dominio']
		. (isset($datos['borrar']) ? ' BAJA' : '') . ' -> ' . ($ok ? 'OK' : 'ERROR') . ' ' . $estado . ': ' . $mensaje
		. ($ok ? '' : ' ' . substr((string)$respuesta, 0, 300)));

	return array('success' => $ok, 'message' => $mensaje);
}
