<?php

// Avisa al panel de la página web cómo quedó un usado después de guardarlo
// (lo llama js/form_usados.js). Lee la unidad de la base, no del formulario: así
// se manda lo que realmente se guardó, también en los guardados parciales.

ini_set('display_errors', 0); // un aviso de PHP rompería el JSON
ob_start(); // ídem cualquier salida de los archivos incluidos (BOM, espacios)
header('Content-Type: application/json');

include("funciones/func_mysql.php");
require_once(__DIR__ . '/funciones/panel_usados.php');
conectar();
mysqli_query($con,"SET NAMES 'utf8'");

function responder($success, $message) {
	ob_end_clean();
	echo json_encode(array('success' => $success, 'message' => $message));
	exit;
}

$id_unidad = isset($_POST['id_unidad']) ? (int)$_POST['id_unidad'] : 0;
$resultado = mysqli_query($con, "SELECT * FROM asignaciones_usados WHERE id_unidad = " . $id_unidad);
$unidad    = $resultado ? mysqli_fetch_assoc($resultado) : null;

if (!$unidad) {
	responder(false, 'No se encontró la unidad');
}

$faltan = panel_usados_faltantes($unidad);

// Entregada: baja en el panel. Alcanza con dominio e interno, sin importar el
// estado, el certificado ni los demás datos.
if ($unidad['entregado'] == 1) {
	if (in_array('dominio', $faltan) || in_array('interno', $faltan)) {
		responder(false, 'La unidad está entregada pero le falta el dominio o el interno');
	}
	$envio = panel_usados_enviar(panel_usados_datos_baja($unidad));
	responder($envio['success'], $envio['message']);
}

if (count($faltan) > 0) {
	// Sólo "Físico Disponible" (1) se publica: en los demás estados es normal que
	// todavía falten datos, no hay nada que avisar.
	if ($unidad['id_estado'] != 1) {
		responder(true, 'Unidad incompleta y no disponible: no se envía al panel');
	}
	responder(false, 'Falta completar: ' . implode(', ', $faltan));
}

$envio = panel_usados_enviar(panel_usados_datos($unidad));
responder($envio['success'], $envio['message']);
