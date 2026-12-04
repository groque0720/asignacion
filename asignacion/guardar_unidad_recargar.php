<?php

// Recarga de la planilla después de guardar una unidad: la incluyen
// guardar_unidad.php y guardar_unidad_gestoria.php. Espera $modelo_activo y
// $text_busqueda definidos, y lee de $_POST los hidden id_perfil,
// es_planilla_tpa y es_planilla_entregas del formulario de unidad.php.

if ($_POST['es_planilla_tpa']!='es_tpa') {

	if ($_POST['id_perfil']==5 ) { // si es planilla entrega

		if ($_POST['es_planilla_entregas']!='es_entrega') { // si es distinto de entregas cargar la planilla asignación

			if ($text_busqueda!='' AND $text_busqueda!=null ) {
				$abuscar=$text_busqueda;
				include ('busqueda_rapida_unidades_cuerpo.php');
			}else{
				include ('contenido_relleno.php');
			}

		}else{ // si es igual a planilla entregas cargo contenido de la planilla de entregas

			if ($text_busqueda!='' AND $text_busqueda!=null ) {
				$abuscar=$text_busqueda;
				include ('entregas_busqueda_rapida_unidades_cuerpo.php');
			}else{
				include('entregas_contenido_relleno.php');
			}

		}


	}else{ // cargo la planilla de asignacion


		if ($text_busqueda!='' AND $text_busqueda!=null ) {
			$abuscar=$text_busqueda;
			include ('busqueda_rapida_unidades_cuerpo.php');
		}else{
			include ('contenido_relleno.php');
		}

	}

}else{

	if ($text_busqueda!='' AND $text_busqueda!=null ) {
		$abuscar=$text_busqueda;
		include ('plan_ahorro_busqueda_rapida_unidades_cuerpo.php');
	}else{
		include ('plan_ahorro_contenido_relleno_total.php');

}
}
?>
