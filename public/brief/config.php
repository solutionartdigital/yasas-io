<?php
// Ajustes PUBLICOS del sistema de formularios.
// Este repositorio es publico, asi que aqui no va ningun secreto:
//  - la clave del panel esta como hash (no se puede revertir)
//  - el correo de aviso va en privado.php, que no se sube al repositorio
//
// privado.php (opcional, se sube a mano una sola vez):
//   <?php return array('correo_aviso' => 'tu@correo.com');

$ajustes = array(

  // Clave del panel, derivada con PBKDF2-SHA256. Para cambiarla hay que
  // generar un hash nuevo; esta en el README.
  'clave_sal'     => 'dfb972996024c4287e8d488b088da454',
  'clave_hash'    => '3e8faf763fa71d33038f5c1b022a7f36deb94318482a019a0c20c681eb853393',
  'clave_vueltas' => 120000,


  // Autoprueba: clave de juguete, publica a proposito. Solo comprueba que el
  // servidor calcula el mismo PBKDF2 que la maquina donde se genero el hash.
  // No da acceso a nada. Se ve en respuestas.php?autoprueba=1
  'auto_clave' => 'comprobacion-de-algoritmo',
  'auto_hash'  => 'b1bec28ab8da26dc2039c60798da6eb354617158856e0e7d6617efdd1a3fa86a',

  // Sin privado.php no se manda ningun correo: las respuestas se ven en el panel.
  'correo_aviso' => '',
  'remitente'    => 'formularios@yasas.io',

  // Desde que paginas se acepta un envio. El formulario de cotizacion de
  // Yaroseg vive en otro dominio, asi que el navegador manda la peticion
  // como "de otro origen" y hay que decir que si, uno por uno. Nunca "*".
  'origenes' => array(
    'https://yasas.io',
    'https://www.yasas.io',
    'https://servicios.yaroseg.com',
  ),

  // Formularios aceptados. Si no esta en esta lista, se rechaza.
  'formularios' => array(
    'yaroseg-mecanica' => 'Yaroseg - Servicios a domicilio (CR)',
    'yaroseg-contacto' => 'Yaroseg Digital - Contacto',
    'yaroseg-vending'  => 'Yaroseg Vending - Contacto',
    'yaroseg-servicios' => 'Yaroseg Services - Cotizacion a domicilio (CR)',
    'otoya-cita'         => 'Centro Medico Otoya - Solicitud de cita',
    'otoya-cuestionario' => 'Centro Medico Otoya - Cuestionario del sitio web',
    'prueba'           => 'Prueba',
  ),
);

// Si existe privado.php, sus valores pisan los de arriba.
$ruta_privada = __DIR__ . '/privado.php';
if (is_file($ruta_privada)) {
    $extra = require $ruta_privada;
    if (is_array($extra)) {
        $ajustes = array_merge($ajustes, $extra);
    }
}

return $ajustes;
