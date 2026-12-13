<?php
declare(strict_types=1);

use App\Core\Config;
use App\Core\Database;
use App\Security\Csrf;
use App\Security\Sanitizer;

require_once dirname(__DIR__) . '/src/bootstrap.php';

$root = dirname(__DIR__);
$failures = 0;

function assertTrue(bool $condition, string $label, int &$failures): void
{
    if ($condition) {
        echo "[PASS] {$label}\n";
        return;
    }

    $failures++;
    echo "[FAIL] {$label}\n";
}

function collectFiles(string $dir, string $ext): array
{
    if (!is_dir($dir)) {
        return [];
    }

    $result = [];
    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir));
    foreach ($iterator as $file) {
        if ($file->isFile() && strtolower($file->getExtension()) === $ext) {
            $result[] = $file->getPathname();
        }
    }
    sort($result);
    return $result;
}

echo "=== ENSAJ Clubs — Verification Suite ===\n\n";

// 1. PHP lint checks
$phpFiles = array_merge(
    [$root . '/index.php'],
    collectFiles($root . '/config', 'php'),
    collectFiles($root . '/routes', 'php'),
    collectFiles($root . '/src', 'php'),
    collectFiles($root . '/public', 'php'),
    collectFiles($root . '/tests', 'php')
);

$phpLintOk = true;
foreach ($phpFiles as $file) {
    $cmd = 'php -l ' . escapeshellarg($file) . ' 2>&1';
    exec($cmd, $out, $code);
    if ($code !== 0) {
        $phpLintOk = false;
        echo "  PHP lint error in {$file}: " . implode(' ', $out) . "\n";
    }
}
assertTrue($phpLintOk && count($phpFiles) > 0, 'PHP syntax check (' . count($phpFiles) . ' files)', $failures);

// 2. JavaScript syntax checks (ES modules)
$jsFiles = collectFiles($root . '/public/assets/js', 'js');
$jsLintOk = true;
foreach ($jsFiles as $file) {
    $cmd = 'node --check ' . escapeshellarg($file) . ' 2>&1';
    exec($cmd, $out, $code);
    if ($code !== 0) {
        $jsLintOk = false;
        echo "  JS syntax error in {$file}: " . implode(' ', $out) . "\n";
    }
}
assertTrue($jsLintOk && count($jsFiles) > 0, 'JavaScript syntax check (' . count($jsFiles) . ' modules)', $failures);

// 3. Config & CSRF
assertTrue(Config::get('app.timezone') === 'Africa/Casablanca', 'Config loads app.timezone', $failures);
assertTrue(count((array)Config::get('domain.club_categories', [])) === 6, 'Config defines 6 club categories', $failures);
assertTrue(strlen(Csrf::token()) === 64, 'Csrf generates 64-char hex token', $failures);

// 4. Sanitizer tests
assertTrue(Sanitizer::cleanString('  ENSAJ  ', 5) === 'ENSAJ', 'Sanitizer::cleanString trims and limits length', $failures);
assertTrue(Sanitizer::whitelist('invalid', ['a', 'b'], 'a') === 'a', 'Sanitizer::whitelist falls back on invalid value', $failures);
assertTrue((bool)preg_match('/^club-robotique-[a-f0-9]{6}$/', Sanitizer::slugify('Club Robotique')), 'Sanitizer::slugify creates clean ASCII slug', $failures);

$pwRejected = false;
try {
    Sanitizer::validatePassword('short', true);
} catch (RuntimeException) {
    $pwRejected = true;
}
assertTrue($pwRejected, 'Sanitizer::validatePassword rejects weak passwords', $failures);

$pwAccepted = true;
try {
    Sanitizer::validatePassword('Admin@12345', true);
} catch (RuntimeException) {
    $pwAccepted = false;
}
assertTrue($pwAccepted, 'Sanitizer::validatePassword accepts strong passwords', $failures);

// 5. Route table integrity
$routes = require $root . '/routes/api.php';
$routesOk = is_array($routes) && count($routes) === 33;
foreach ($routes as $action => $spec) {
    if (!is_array($spec) || count($spec) !== 3) {
        $routesOk = false;
        break;
    }
    [$method, $controller, $handler] = $spec;
    if (!in_array($method, ['GET', 'POST'], true) || !class_exists($controller) || !method_exists($controller, $handler)) {
        $routesOk = false;
        echo "  Broken route '{$action}'\n";
    }
}
assertTrue($routesOk, 'API routes map cleanly to existing controllers (' . count($routes) . ' actions)', $failures);

// 6. Database connectivity & schema sanity check
try {
    $tables = Database::connection()->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
    $requiredTables = ['users', 'clubs', 'club_poles', 'club_board_members', 'memberships', 'events', 'event_program', 'event_registrations', 'notifications', 'audit_logs'];
    $missing = array_diff($requiredTables, $tables);
    assertTrue(count($missing) === 0, 'Database schema contains all 10 required tables', $failures);
} catch (Throwable $e) {
    assertTrue(false, 'Database connection check failed: ' . $e->getMessage(), $failures);
}

echo "\n" . ($failures === 0 ? "ALL CHECKS PASSED.\n" : "{$failures} CHECK(S) FAILED.\n");
exit($failures === 0 ? 0 : 1);
