<?php

// Borra un usado: primero en el panel de la página web y, sólo si el panel lo
// confirma, en asignación. Si se borrara igual, la unidad quedaría publicada y ya
// no habría desde dónde volver a avisar. Ante un error responde 502 y no borra.

include("funciones/func_mysql.php");
require_once(__DIR__ . '/funciones/panel_usados.php');
conectar();
mysqli_query($con,"SET NAMES 'utf8'");

$id_unidad = isset($_POST['id_unidad']) ? (int)$_POST['id_unidad'] : 0;
$resultado = mysqli_query($con, "SELECT * FROM asignaciones_usados WHERE id_unidad = " . $id_unidad);

if (!$resultado) {
	http_response_code(500);
	echo "No se pudo leer la unidad.";
	exit;
}

$unidad = mysqli_fetch_assoc($resultado);

if (!$unidad) {
	exit; // ya no existe
}

// Un alta cancelada (sin guardar o sin dominio) nunca llegó al panel.
if ($unidad['guardado'] == 1 && trim($unidad['dominio']) != '' && $unidad['interno'] > 0) {
	$envio = panel_usados_enviar(panel_usados_datos_baja($unidad));
	if (!$envio['success']) {
		http_response_code(502);
		echo $envio['message'];
		exit;
	}
}

if (!mysqli_query($con, "DELETE FROM asignaciones_usados WHERE id_unidad = " . $id_unidad)) {
	http_response_code(500);
	echo "No se pudo eliminar la unidad en asignación.";
}
