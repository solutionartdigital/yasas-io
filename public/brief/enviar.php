<?php
// Recibe una respuesta de formulario, la guarda en datos/respuestas.jsonl
// y manda un aviso por correo. Devuelve JSON.

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

function salir($datos, $codigo = 200) {
    http_response_code($codigo);
    echo json_encode($datos, JSON_UNESCAPED_UNICODE);
    exit;
}

define('GUARDA', "<?php exit; /* No abrir en el navegador. Las lineas de abajo son los datos. */ ?>");

// Agrega una linea al final del archivo. Si el archivo es nuevo le pone la
// cabecera de guarda. Devuelve true si se pudo escribir.
function agregar_linea($ruta, $linea) {
    $fh = @fopen($ruta, 'ab');
    if (!$fh) {
        return false;
    }
    @flock($fh, LOCK_EX);
    $info = @fstat($fh);
    if (!$info || (int) $info['size'] === 0) {
        @fwrite($fh, GUARDA . "\n");
    }
    $bien = @fwrite($fh, $linea . "\n");
    @flock($fh, LOCK_UN);
    @fclose($fh);
    return $bien !== false;
}

function recortar($texto, $largo) {
    if (function_exists('mb_substr')) {
        return mb_substr($texto, 0, $largo, 'UTF-8');
    }
    return substr($texto, 0, $largo);
}

$cfg = require __DIR__ . '/config.php';

// ---- permiso de otro origen ----
// El formulario de Yaroseg se sirve desde su propio dominio. El navegador
// solo deja que llegue aqui si respondemos que ese origen esta permitido.
// Se comprueba contra la lista de config.php: nunca '*', y sin credenciales.
$origen = isset($_SERVER['HTTP_ORIGIN']) ? $_SERVER['HTTP_ORIGIN'] : '';
$permitidos = isset($cfg['origenes']) && is_array($cfg['origenes']) ? $cfg['origenes'] : array();
$origen_ok = $origen !== '' && in_array($origen, $permitidos, true);
if ($origen_ok) {
    header('Access-Control-Allow-Origin: ' . $origen);
    header('Vary: Origin');
}

// El navegador pregunta antes de mandar (preflight), porque el cuerpo va en JSON.
if (isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    if ($origen_ok) {
        header('Access-Control-Allow-Methods: POST, OPTIONS');
        header('Access-Control-Allow-Headers: content-type');
        header('Access-Control-Max-Age: 86400');
        http_response_code(204);
    } else {
        http_response_code(403);
    }
    exit;
}

if (!isset($_SERVER['REQUEST_METHOD']) || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    salir(array('ok' => false, 'error' => 'metodo-no-permitido'), 405);
}

// Un envio con cabecera Origin que no esta en la lista no se guarda.
if ($origen !== '' && !$origen_ok) {
    salir(array('ok' => false, 'error' => 'origen-no-permitido'), 403);
}

$MAXIMO = 32768;
$crudo = file_get_contents('php://input');
if ($crudo === false || $crudo === '') {
    salir(array('ok' => false, 'error' => 'cuerpo-vacio'), 400);
}
if (strlen($crudo) > $MAXIMO) {
    salir(array('ok' => false, 'error' => 'demasiado-grande'), 413);
}

$entrada = json_decode($crudo, true);
if (!is_array($entrada)) {
    salir(array('ok' => false, 'error' => 'json-invalido'), 400);
}

// Campo trampa: los bots rellenan todos los campos, las personas no lo ven.
// Se responde que todo bien para que el bot no reintente, pero no se guarda nada.
if (isset($entrada['trampa']) && is_string($entrada['trampa']) && trim($entrada['trampa']) !== '') {
    salir(array('ok' => true, 'id' => 'descartado'));
}

$formulario = isset($entrada['formulario']) && is_string($entrada['formulario']) ? trim($entrada['formulario']) : '';
if ($formulario === '' || !isset($cfg['formularios'][$formulario])) {
    salir(array('ok' => false, 'error' => 'formulario-desconocido'), 400);
}

if (!isset($entrada['datos']) || !is_array($entrada['datos'])) {
    salir(array('ok' => false, 'error' => 'faltan-datos'), 400);
}

$resumen = isset($entrada['resumen']) && is_string($entrada['resumen']) ? recortar($entrada['resumen'], 8000) : '';
$titulo  = $cfg['formularios'][$formulario];

// ---- guardar ----
$carpeta = __DIR__ . '/datos';
if (!is_dir($carpeta)) {
    @mkdir($carpeta, 0755, true);
}
$archivo = $carpeta . '/respuestas.php';

if (is_file($archivo) && filesize($archivo) > 5 * 1024 * 1024) {
    salir(array('ok' => false, 'error' => 'archivo-lleno'), 507);
}

try {
    $id = bin2hex(random_bytes(8));
} catch (Exception $e) {
    $id = uniqid('r', true);
}

$registro = array(
    'id'         => $id,
    'formulario' => $formulario,
    'titulo'     => $titulo,
    'creado_en'  => gmdate('c'),
    'resumen'    => $resumen,
    'datos'      => $entrada['datos'],
    'agente'     => isset($_SERVER['HTTP_USER_AGENT']) ? substr($_SERVER['HTTP_USER_AGENT'], 0, 250) : '',
);

$linea = json_encode($registro, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
if ($linea === false) {
    salir(array('ok' => false, 'error' => 'no-serializable'), 400);
}

// Se guarda como .php con una primera linea que corta la ejecucion: si alguien
// pide el archivo en el navegador, el servidor lo ejecuta y no devuelve nada.
if (!agregar_linea($archivo, $linea)) {
    salir(array('ok' => false, 'error' => 'no-se-puede-escribir'), 500);
}

// ---- aviso por correo ----
$correo_ok = null;
if (!empty($cfg['correo_aviso'])) {
    $asunto = '=?UTF-8?B?' . base64_encode('Nueva respuesta: ' . $titulo) . '?=';

    $base = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? 'https://' : 'http://')
          . (isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : '')
          . rtrim(dirname(isset($_SERVER['SCRIPT_NAME']) ? $_SERVER['SCRIPT_NAME'] : ''), '/');

    $cuerpo = "Formulario: " . $titulo . "\n"
            . "Fecha: " . gmdate('d/m/Y H:i') . " UTC\n"
            . "\n" . $resumen . "\n\n"
            . "-- \nVer todas las respuestas: " . $base . "/respuestas.php\n";

    $cabeceras  = "MIME-Version: 1.0\r\n";
    $cabeceras .= "Content-Type: text/plain; charset=UTF-8\r\n";
    $cabeceras .= "Content-Transfer-Encoding: 8bit\r\n";
    $cabeceras .= "From: Formularios <" . $cfg['remitente'] . ">\r\n";
    $cabeceras .= "Reply-To: " . $cfg['remitente'] . "\r\n";

    $correo_ok = @mail($cfg['correo_aviso'], $asunto, $cuerpo, $cabeceras);

    if (!$correo_ok) {
        agregar_linea($carpeta . '/avisos-fallidos.php',
            gmdate('c') . ' no se pudo enviar el aviso de ' . $formulario);
    }
}

// La respuesta ya está guardada: aunque el correo falle, el dato no se pierde.
salir(array('ok' => true, 'id' => $id, 'correo' => $correo_ok));
