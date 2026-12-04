<?php

// Guardado parcial de la ficha de usado (usado.php). Actualiza SÓLO las columnas
// que funciones/permisos_usados.php le habilita al usuario logueado:
//   fecha_cancelacion                       (Cancelación)
//   fec_entrega (+ entregado), nro_remito   (Entrega de unidad)
// Lo demás de la ficha no se toca: les llega deshabilitado y ni viaja en el POST.
// Devuelve la planilla de usados recargada, igual que guardar_usado.php.

include("funciones/func_mysql.php");
require_once(__DIR__ . '/funciones/permisos_usados.php');
conectar();
mysqli_query($con,"SET NAMES 'utf8'");

@session_start();

$campos = array();
if (isset($_SESSION['autentificado']) && $_SESSION['autentificado'] === 'SI') {
	$campos = usados_campos_parciales($_SESSION['id']);
}

if (count($campos) == 0) {
	http_response_code(403);
	echo "<script>swal('Sin permiso', 'No tenés permiso para guardar esta unidad.', 'error');</script>";
	exit;
}

// '' -> null (vaciar el campo); 'YYYY-MM-DD' válida -> la fecha; otra cosa -> false.
function fecha_usado($valor) {
	$valor = trim($valor);
	if ($valor === '') {
		return null;
	}
	if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $valor, $m) && checkdate((int)$m[2], (int)$m[3], (int)$m[1])) {
		return $valor;
	}
	return false;
}

$id_unidad = isset($_POST['id_unidad']) ? (int)$_POST['id_unidad'] : 0;
$res = mysqli_query($con, "SELECT id_unidad FROM asignaciones_usados WHERE id_unidad = ".$id_unidad);

if (!$res || mysqli_num_rows($res) == 0) {
	http_response_code(404);
	echo "<script>swal('Unidad no encontrada', 'No se pudo guardar.', 'error');</script>";
	exit;
}

$sets  = array();
$error = '';

// isset: un campo deshabilitado no viaja en el POST -> no se toca.
if (in_array('fecha_cancelacion', $campos) && isset($_POST['fecha_cancelacion'])) {
	$f = fecha_usado($_POST['fecha_cancelacion']);
	if ($f === false) {
		$error = "La fecha de Cancelación no es válida.";
	} else {
		$sets[] = "fecha_cancelacion = ".($f === null ? "null" : "'".$f."'");
	}
}

if (in_array('fec_entrega', $campos) && isset($_POST['fec_entrega'])) {
	$f = fecha_usado($_POST['fec_entrega']);
	if ($f === false) {
		$error = "La fecha de Entrega no es válida.";
	} elseif ($f === null) {
		$sets[] = "fec_entrega = null";
		$sets[] = "entregado = 0";
	} else {
		$sets[] = "fec_entrega = '".$f."'";
		$sets[] = "entregado = 1";
	}
}

if (in_array('nro_remito', $campos) && isset($_POST['nro_remito'])) {
	$sets[] = "nro_remito = '".mysqli_real_escape_string($con, trim($_POST['nro_remito']))."'";
}

if ($error != '') {
	echo "<script>swal('No se guardó', '".$error."', 'error');</script>";
} elseif (count($sets) > 0) {
	if (!mysqli_query($con, "UPDATE asignaciones_usados SET ".implode(", ", $sets)." WHERE id_unidad = ".$id_unidad)) {
		echo "<script>swal('No se guardó', 'Error al guardar la unidad.', 'error');</script>";
	}
}

$cargado = "si";
include('carga_unidades_usados.php');
