<?php

// Guardado restringido de la ficha de unidad para gestoría (quiénes: ver
// funciones/permisos_gestoria.php). Actualiza SÓLO:
//   fec_entrega (+ entregada), nro_remito, fec_inscripcion (+ patentada), patente
// con las mismas reglas que guardar_unidad.php. Lo demás de la ficha no se toca:
// esos campos les llegan deshabilitados y ni siquiera viajan en el POST.
// Devuelve la planilla recargada, igual que guardar_unidad.php.

include("funciones/func_mysql.php");
require_once(__DIR__ . '/funciones/permisos_gestoria.php');
conectar();
mysqli_query($con,"SET NAMES 'utf8'");

@session_start();

if (!isset($_SESSION['autentificado']) || $_SESSION['autentificado'] !== 'SI' || !es_solo_gestoria($_SESSION['id'])) {
	http_response_code(403);
	echo "<script>swal('Sin permiso', 'No tenés permiso para guardar esta unidad.', 'error');</script>";
	exit;
}

// Variables que esperan los includes de recarga de la planilla.
$id_perfil   = $_SESSION["idperfil"];
$id_sucursal = $_SESSION["idsuc"];
$id_usuario  = $_SESSION["id"];
$nom_asesor  = $_SESSION["usuario"];
$text_busqueda = isset($_POST['text_busqueda']) ? mysqli_real_escape_string($con, $_POST['text_busqueda']) : '';

// '' -> null (vaciar el campo); 'YYYY-MM-DD' válida -> la fecha; otra cosa -> false.
function fecha_gestoria($valor) {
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
$res = mysqli_query($con, "SELECT id_modelo, fec_cancelacion FROM asignaciones WHERE id_unidad = ".$id_unidad);
$unidad = $res ? mysqli_fetch_array($res) : null;

if (!$unidad) {
	echo "<script>swal('Unidad no encontrada', 'No se pudo guardar.', 'error');</script>";
	exit;
}

$modelo_activo = (int)$unidad['id_modelo'];
$sets  = array();
$error = '';

// Entrega y remito: sólo con la unidad cancelada (misma regla que unidad.php,
// que si no los deshabilita). isset: deshabilitados no viajan -> no se tocan.
$cancelada = ($unidad['fec_cancelacion'] != '' AND $unidad['fec_cancelacion'] != null);

if ($cancelada AND isset($_POST['fec_entrega'])) {
	$f = fecha_gestoria($_POST['fec_entrega']);
	if ($f === false) {
		$error = "La fecha de Entrega no es válida.";
	} elseif ($f === null) {
		$sets[] = "fec_entrega = null";
		$sets[] = "entregada = 0";
	} else {
		$sets[] = "fec_entrega = '".$f."'";
		$sets[] = "entregada = 1";
	}
}

if ($cancelada AND isset($_POST['nro_remito'])) {
	$sets[] = "nro_remito = '".mysqli_real_escape_string($con, trim($_POST['nro_remito']))."'";
}

if (isset($_POST['fec_inscripcion'])) {
	$f = fecha_gestoria($_POST['fec_inscripcion']);
	if ($f === false) {
		$error = "La Fec. Insc no es válida.";
	} elseif ($f === null) {
		$sets[] = "fec_inscripcion = null";
		$sets[] = "patentada = 0";
	} else {
		$sets[] = "fec_inscripcion = '".$f."'";
		$sets[] = "patentada = 1";
	}
}

if (isset($_POST['patente'])) {
	$sets[] = "patente = '".mysqli_real_escape_string($con, trim($_POST['patente']))."'";
}

if ($error != '') {
	echo "<script>swal('No se guardó', '".$error."', 'error');</script>";
} elseif (count($sets) > 0) {
	// El trigger de auditoría registra cada campo que cambie (conectar() setea el usuario).
	mysqli_query($con, "UPDATE asignaciones SET ".implode(", ", $sets)." WHERE id_unidad = ".$id_unidad);

	// Avisa a las planillas abiertas de este modelo que se recarguen (ver a_modificaciones.php).
	mysqli_query($con, "INSERT INTO a_modificaciones (modelo_activo, fecha) VALUES (".$modelo_activo.", '".date("Y-m-d")."')");
}

include('guardar_unidad_recargar.php');
