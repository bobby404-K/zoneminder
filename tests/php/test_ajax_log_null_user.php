<?php
// Regression test for issue #9608: web/ajax/log.php must not dereference
// $user->Username() when $user is null in task=create.

$path = __DIR__ . '/../../web/ajax/log.php';
$src = file_get_contents($path);
if ($src === false) {
  fwrite(STDERR, "FAIL - cannot read $path\n");
  exit(1);
}

if (!preg_match('/if\s*\(\s*!\$user\s+or\s+\(!canEdit\(\'System\'\)\s+and\s+!ZM_LOG_INJECT\)\)\s*\{.*?\}\s*else\s*\{/s', $src, $m)) {
  fwrite(STDERR, "FAIL - create permission block not found in $path\n");
  exit(1);
}
$block = $m[0] . "\n  \$created = true;\n}";

define('ZM_LOG_INJECT', false);
function canEdit($section) { return false; }
function validHtmlStr($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

class FakeUser {
  private $name;
  public function __construct($name) { $this->name = $name; }
  public function Username() { return $this->name; }
}

$failures = 0;
function check($name, $ok) {
  global $failures;
  echo ($ok ? 'ok' : 'FAIL') . " - $name\n";
  if (!$ok) $failures++;
}

// Case 1: null $user does not crash
$user = null;
$message = '';
$created = false;
eval($block);
check('null user produces error without crashing', !$created && str_contains($message, 'anonymous'));

// Case 2: non-null unprivileged user includes escaped username
$user = new FakeUser('alice');
$message = '';
$created = false;
eval($block);
check('non-null user includes username', !$created && str_contains($message, 'alice'));

exit($failures ? 1 : 0);
