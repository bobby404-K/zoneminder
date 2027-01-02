<?php
// Regression test for issue #9607: web/ajax/stream.php must reject non-scalar
// connkey/command parameters (e.g. command[]=1) instead of throwing a TypeError
// in pack('lc', MSG_CMD, $_REQUEST['command']).

$path = __DIR__ . '/../../web/ajax/stream.php';
$src = file_get_contents($path);
if ($src === false) {
  fwrite(STDERR, "FAIL - cannot read $path\n");
  exit(1);
}

if (!preg_match('/if\s*\(\s*empty\(\$_REQUEST\[\'connkey\'\]\).*?ajaxError\([^;]+;\s*\}/s', $src, $m)) {
  fwrite(STDERR, "FAIL - guard block not found in $path\n");
  exit(1);
}
$guard = $m[0];

define('HTTP_STATUS_OK', 200);
define('STREAM_ERR_INVALID', 'invalid');

$errors = [];
function ajaxError($message, $code = 200, $type = null) {
  global $errors;
  $errors[] = [$message, $code, $type];
  throw new RuntimeException('AJAX_ERROR');
}

$failures = 0;
function check($name, $ok) {
  global $failures;
  echo ($ok ? 'ok' : 'FAIL') . " - $name\n";
  if (!$ok) $failures++;
}

function run_guard($req, $guard) {
  global $errors;
  $errors = [];
  $_REQUEST = $req;
  try {
    eval($guard);
    return false; // allowed through
  } catch (RuntimeException $e) {
    return $e->getMessage() === 'AJAX_ERROR';
  }
}

check('array command is rejected', run_guard(['connkey' => '123', 'command' => ['1']], $guard));
check('array connkey is rejected', run_guard(['connkey' => ['123'], 'command' => '1'], $guard));
check('empty command is rejected', run_guard(['connkey' => '123', 'command' => ''], $guard));
check('valid scalar connkey and command are allowed', !run_guard(['connkey' => '123', 'command' => '1'], $guard));

exit($failures ? 1 : 0);
