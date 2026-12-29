<?php

// Usados para el control diario del panel de la página web (comando
// usados:control-asignacion). Sólo los datos que se comparan: sin clientes, dueños
// ni costos. Responde únicamente a la IP del servidor del panel.

ini_set('display_errors', 0); // un aviso de PHP rompería el JSON
ob_start();

$ips_permitidas = array('35.193.59.57'); // panelweb.derkayvargas.com

function responder($codigo, $datos) {
	ob_end_clean();
	http_response_code($codigo);
	header('Content-Type: application/json; charset=utf-8');
	echo json_encode($datos);
	exit;
}

if (!in_array($_SERVER['REMOTE_ADDR'], $ips_permitidas, true)) {
	responder(403, array('error' => 'IP no autorizada: ' . $_SERVER['REMOTE_ADDR']));
}

include(__DIR__ . '/../funciones/func_mysql.php');
conectar();
mysqli_query($con, "SET NAMES 'utf8'");

// Activos y los entregados del último año (para poder decir cuándo se entregó
// una unidad que sigue en el panel).
$SQL = "SELECT u.interno, u.dominio, u.vehiculo, u.id_estado, e.estado_usado, u.estado_reserva,
               u.precio_venta, u.entregado, u.fec_entrega
          FROM asignaciones_usados u
          LEFT JOIN asignaciones_usados_estados e ON e.id_estado_usado = u.id_estado
         WHERE u.guardado = 1
           AND (u.entregado = 0 OR u.fec_entrega >= DATE_SUB(CURDATE(), INTERVAL 1 YEAR))
         ORDER BY u.interno";
$resultado = mysqli_query($con, $SQL);

if (!$resultado) {
	error_log('[usados-panel] listado: ' . mysqli_error($con));
	responder(500, array('error' => 'No se pudieron leer los usados'));
}

$unidades = array();
while ($u = mysqli_fetch_assoc($resultado)) {
	$unidades[] = array(
		'interno'        => trim($u['interno']),
		'dominio'        => trim($u['dominio']),
		'vehiculo'       => trim($u['vehiculo']),
		'id_estado'      => (int)$u['id_estado'],
		'estado'         => $u['estado_usado'],
		'estado_reserva' => (int)$u['estado_reserva'],
		'precio_venta'   => (float)$u['precio_venta'],
		'entregado'      => (int)$u['entregado'],
		'fec_entrega'    => $u['fec_entrega']
	);
}

responder(200, array('unidades' => $unidades));
