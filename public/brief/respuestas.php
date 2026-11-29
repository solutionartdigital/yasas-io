<?php
// Panel de respuestas. Protegido por la clave de config.php.
// Diagnóstico: respuestas.php?revisar=1 (hay que estar dentro).

$cfg = require __DIR__ . '/config.php';

ini_set('session.cookie_httponly', '1');
ini_set('session.cookie_samesite', 'Strict');
if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
    ini_set('session.cookie_secure', '1');
}
session_start();

if (isset($_GET['salir'])) {
    $_SESSION = array();
    session_destroy();
    header('Location: respuestas.php');
    exit;
}

$error = '';
// La clave guardada es un hash PBKDF2, no la clave en claro.
function clave_correcta($cfg, $intento) {
    if (empty($cfg['clave_hash']) || empty($cfg['clave_sal'])) {
        return false;
    }
    $vueltas = isset($cfg['clave_vueltas']) ? (int) $cfg['clave_vueltas'] : 120000;
    $calculado = hash_pbkdf2('sha256', $intento, $cfg['clave_sal'], $vueltas, 0, false);
    return hash_equals((string) $cfg['clave_hash'], $calculado);
}

if (isset($_POST['clave'])) {
    if (is_string($_POST['clave']) && clave_correcta($cfg, $_POST['clave'])) {
        $_SESSION['dentro'] = true;
        header('Location: respuestas.php');
        exit;
    }
    $error = 'Clave incorrecta.';
    usleep(600000);
}

$dentro = !empty($_SESSION['dentro']);

function e($t) { return htmlspecialchars((string) $t, ENT_QUOTES, 'UTF-8'); }

$carpeta = __DIR__ . '/datos';
$archivo = $carpeta . '/respuestas.php';

// ---- descarga del archivo completo ----
if ($dentro && isset($_GET['descargar']) && is_file($archivo)) {
    header('Content-Type: application/json; charset=utf-8');
    header('Content-Disposition: attachment; filename="respuestas.jsonl"');
    foreach (file($archivo, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $l) {
        if (is_array(json_decode($l, true))) echo $l, "\n";
    }
    exit;
}

$respuestas = array();
if ($dentro && is_file($archivo)) {
    $lineas = file($archivo, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($lineas) {
        foreach ($lineas as $l) {
            $r = json_decode($l, true);
            if (is_array($r)) $respuestas[] = $r;
        }
    }
    $respuestas = array_reverse($respuestas);
}
?><!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="robots" content="noindex, nofollow">
<title>Respuestas de formularios</title>
<style>
:root{
  --paper:#F6F6F3; --card:#FFFFFF; --ink:#16201B; --muted:#5E6B64; --line:#DCDFD9;
  --green:#149A3F; --green-deep:#0C7730; --green-soft:#E8F5EC; --red:#C8102E;
  --body:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;
  --mono:ui-monospace,'SF Mono',Menlo,Consolas,monospace;
  color-scheme:light;
}
@media (prefers-color-scheme:dark){
  :root{--paper:#11150F;--card:#1A201B;--ink:#EAEFE9;--muted:#9AA79F;--line:#2C3530;
        --green:#3FBE63;--green-deep:#2FA651;--green-soft:#17301F;--red:#F0657A;color-scheme:dark}
}
*{box-sizing:border-box}
body{margin:0;background:var(--paper);color:var(--ink);font-family:var(--body);font-size:16px;line-height:1.55}
.wrap{max-width:780px;margin:0 auto;padding-left:max(16px,env(safe-area-inset-left,0px));padding-right:max(16px,env(safe-area-inset-right,0px));padding-block:32px 60px}
h1{font-size:25px;margin:0 0 4px;letter-spacing:-.01em}
.top{display:flex;justify-content:space-between;align-items:baseline;gap:12px;flex-wrap:wrap;margin-bottom:6px}
.muted{color:var(--muted);font-size:14px}
a{color:var(--green-deep)}
@media (prefers-color-scheme:dark){a{color:var(--green)}}
.card{background:var(--card);border:1px solid var(--line);border-radius:12px;padding:18px;margin-top:18px}
.resp{background:var(--card);border:1px solid var(--line);border-radius:12px;margin-top:18px;overflow:hidden}
.resp-h{display:flex;justify-content:space-between;align-items:baseline;gap:10px;flex-wrap:wrap;padding:14px 16px;border-bottom:1px solid var(--line);background:var(--green-soft)}
.resp-h b{font-size:15px}
.resp-h .fecha{font-family:var(--mono);font-size:12px;color:var(--muted)}
.resp pre{margin:0;padding:16px;white-space:pre-wrap;word-break:break-word;font-family:var(--mono);font-size:12.5px;line-height:1.6}
.resp-f{padding:0 16px 14px}
label{display:block;font-family:var(--mono);font-size:11px;letter-spacing:.07em;text-transform:uppercase;color:var(--muted);margin-bottom:6px}
input[type=password]{width:100%;font:inherit;font-size:16px;padding:12px;border:1px solid var(--line);border-radius:8px;background:var(--paper);color:var(--ink)}
input[type=password]:focus{outline:none;border-color:var(--green);box-shadow:0 0 0 3px var(--green-soft)}
.btn{font:inherit;font-weight:600;font-size:15px;border:1px solid transparent;border-radius:9px;padding:12px 18px;cursor:pointer;background:var(--green);color:#fff;text-decoration:none;display:inline-block}
.btn:hover{background:var(--green-deep)}
.btn-min{background:transparent;color:var(--ink);border-color:var(--line);font-size:13px;padding:7px 12px}
.btn-min:hover{border-color:var(--green);color:var(--green);background:transparent}
.err{color:var(--red);font-size:14px;margin:10px 0 0}
.vacio{text-align:center;color:var(--muted);padding:40px 16px}
table{border-collapse:collapse;width:100%;font-size:14px}
td{padding:7px 0;border-bottom:1px solid var(--line);vertical-align:top}
td:first-child{color:var(--muted);padding-right:14px;white-space:nowrap}
.si{color:var(--green-deep);font-weight:600}
.no{color:var(--red);font-weight:600}
@media (prefers-color-scheme:dark){.si{color:var(--green)}}
</style>
</head>
<body>
<div class="wrap">

<?php if (!$dentro): ?>

  <h1>Respuestas</h1>
  <p class="muted">Panel privado.</p>

  <?php if (isset($_GET['autoprueba'])):
      $pbkdf2_ok = function_exists('hash_pbkdf2');
      $coincide = $pbkdf2_ok && !empty($cfg['auto_clave']) && !empty($cfg['auto_hash'])
          && hash_equals((string) $cfg['auto_hash'],
                 hash_pbkdf2('sha256', $cfg['auto_clave'], $cfg['clave_sal'], (int) $cfg['clave_vueltas'], 0, false));
  ?>
  <div class="card">
    <table>
      <tr><td>PHP</td><td><?= e(PHP_VERSION) ?></td></tr>
      <tr><td>hash_pbkdf2</td><td><?= $pbkdf2_ok ? '<span class="si">disponible</span>' : '<span class="no">falta</span>' ?></td></tr>
      <tr><td>Clave del panel</td><td><?= $coincide
          ? '<span class="si">el servidor calcula el mismo hash — la clave va a funcionar</span>'
          : '<span class="no">el servidor calcula un hash distinto — la clave NO va a funcionar</span>' ?></td></tr>
    </table>
    <p class="muted" style="margin:12px 0 0">Esta comprobación usa una clave de juguete, no la real.</p>
  </div>
  <?php endif; ?>
  <div class="card">
    <form method="post">
      <label for="clave">Clave</label>
      <input type="password" id="clave" name="clave" autocomplete="current-password" autofocus>
      <?php if ($error): ?><p class="err"><?= e($error) ?></p><?php endif; ?>
      <p style="margin:14px 0 0"><button class="btn" type="submit">Entrar</button></p>
    </form>
  </div>

<?php else: ?>

  <div class="top">
    <div>
      <h1>Respuestas</h1>
      <p class="muted"><?= count($respuestas) ?> en total</p>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap">
      <?php if ($respuestas): ?><a class="btn btn-min" href="?descargar=1">Descargar todo</a><?php endif; ?>
      <a class="btn btn-min" href="?revisar=1">Diagnóstico</a>
      <a class="btn btn-min" href="?salir=1">Salir</a>
    </div>
  </div>

  <?php if (isset($_GET['revisar'])):
      $escribible = is_dir($carpeta) && is_writable($carpeta);
      $mail_ok = function_exists('mail');
      $ruta_fallos = $carpeta . '/avisos-fallidos.php';
      $fallos = '';
      if (is_file($ruta_fallos)) {
          $ls = file($ruta_fallos, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
          foreach ($ls as $l) { if (strpos($l, '<?php') !== 0) $fallos .= $l . "\n"; }
          $fallos = trim($fallos);
      }
  ?>
  <div class="card">
    <table>
      <tr><td>PHP</td><td><?= e(PHP_VERSION) ?></td></tr>
      <tr><td>Carpeta <code>datos/</code></td><td><?= $escribible ? '<span class="si">se puede escribir</span>' : '<span class="no">NO se puede escribir — hay que darle permiso 755</span>' ?></td></tr>
      <tr><td>Archivo</td><td><?= is_file($archivo) ? e(number_format(filesize($archivo))) . ' bytes' : 'todavía no existe (normal si no hay respuestas)' ?></td></tr>
      <tr><td>Envío de correo</td><td><?= $mail_ok ? '<span class="si">disponible</span>' : '<span class="no">no disponible en este hosting</span>' ?></td></tr>
      <tr><td>Aviso va a</td><td><?= $cfg['correo_aviso'] ? e($cfg['correo_aviso']) : 'desactivado' ?></td></tr>
      <tr><td>Avisos fallidos</td><td><?= $fallos ? '<span class="no">' . e($fallos) . '</span>' : 'ninguno' ?></td></tr>
    </table>
  </div>
  <?php endif; ?>

  <?php if (!$respuestas): ?>
    <div class="resp"><p class="vacio">Todavía no hay respuestas.<br>Cuando alguien envíe el formulario, aparece acá.</p></div>
  <?php else: foreach ($respuestas as $i => $r):
      $t = isset($r['titulo']) ? $r['titulo'] : (isset($r['formulario']) ? $r['formulario'] : 'Formulario');
      $f = isset($r['creado_en']) ? date('d/m/Y H:i', strtotime($r['creado_en'])) : '';
      $txt = isset($r['resumen']) && $r['resumen'] !== '' ? $r['resumen'] : json_encode(isset($r['datos']) ? $r['datos'] : array(), JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
  ?>
    <div class="resp">
      <div class="resp-h"><b><?= e($t) ?></b><span class="fecha"><?= e($f) ?></span></div>
      <pre id="r<?= (int) $i ?>"><?= e($txt) ?></pre>
      <div class="resp-f"><button class="btn btn-min" type="button" data-copiar="r<?= (int) $i ?>">Copiar</button></div>
    </div>
  <?php endforeach; endif; ?>

  <script>
  document.addEventListener('click', function (ev) {
    var b = ev.target.closest('[data-copiar]');
    if (!b) return;
    var pre = document.getElementById(b.getAttribute('data-copiar'));
    if (!pre) return;
    var fin = function () { b.textContent = 'Copiado'; setTimeout(function () { b.textContent = 'Copiar'; }, 1600); };
    var sel = function () {
      var r = document.createRange(); r.selectNodeContents(pre);
      var s = window.getSelection(); s.removeAllRanges(); s.addRange(r);
      b.textContent = 'Seleccioná y copiá'; setTimeout(function () { b.textContent = 'Copiar'; }, 2600);
    };
    if (navigator.clipboard && navigator.clipboard.writeText) navigator.clipboard.writeText(pre.textContent).then(fin, sel);
    else sel();
  });
  </script>

<?php endif; ?>

</div>
</body>
</html>
