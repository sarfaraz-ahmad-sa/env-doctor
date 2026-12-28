<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use EnvDoctor\Doctor;
use EnvDoctor\EnvFile;
use EnvDoctor\Finding;

$passed = 0;
$failed = 0;

function check(string $name, bool $condition): void
{
    global $passed, $failed;
    if ($condition) {
        $passed++;
        echo "PASS  {$name}\n";
    } else {
        $failed++;
        echo "FAIL  {$name}\n";
    }
}

/** @return list<string> */
function codes(array $findings): array
{
    return array_map(static fn (Finding $f): string => $f->code, $findings);
}

// Parser
$env = EnvFile::parse("APP_ENV=production\nAPP_DEBUG=true # inline comment\nexport APP_KEY=\"base64:abc\"\n# comment\nQUOTED='value with spaces'\n");
check('parses APP_ENV', $env->get('APP_ENV') === 'production');
check('strips inline comment', $env->get('APP_DEBUG') === 'true');
check('supports export keyword', $env->get('APP_KEY') === 'base64:abc');
check('keeps quoted value with spaces', $env->get('QUOTED') === 'value with spaces');
check('ignores comments', !$env->has('# comment'));

$bad = EnvFile::parse("THIS IS NOT VALID\nGOOD=1\n");
check('reports invalid line', count($bad->problems()) === 1);

// Production checks
$prod = EnvFile::parse("APP_ENV=production\nAPP_DEBUG=true\nAPP_KEY=base64:abc\nAPP_URL=http://example.com\nDB_CONNECTION=mysql\nDB_PASSWORD=root\nLOG_LEVEL=debug\n");
$findings = Doctor::check($prod);
$c = codes($findings);
check('debug true in production is error', in_array('debug-in-production', $c, true));
check('weak db password is error', in_array('weak-db-password', $c, true));
check('http url warning', in_array('http-app-url', $c, true));
check('insecure session warning', in_array('insecure-session-cookie', $c, true));
check('debug log level warning', in_array('debug-log-level', $c, true));
check('exit code is 1 on error', Doctor::exitCode($findings) === 1);

// Healthy production config
$healthy = EnvFile::parse("APP_ENV=production\nAPP_DEBUG=false\nAPP_KEY=base64:abc\nAPP_URL=https://example.com\nSESSION_SECURE_COOKIE=true\nLOG_LEVEL=warning\nDB_CONNECTION=mysql\nDB_PASSWORD=Str0ng!Pass\nQUEUE_CONNECTION=redis\n");
$healthyFindings = Doctor::check($healthy);
check('healthy production has no findings', $healthyFindings === []);
check('healthy exit code 0', Doctor::exitCode($healthyFindings) === 0);

// Missing key and sqlite exception
$local = EnvFile::parse("APP_ENV=local\nAPP_DEBUG=true\nDB_CONNECTION=sqlite\n");
$localFindings = Doctor::check($local);
$lc = codes($localFindings);
check('missing app key detected', in_array('missing-app-key', $lc, true));
check('no debug-in-production for local', !in_array('debug-in-production', $lc, true));
check('sqlite does not trigger empty db password', !in_array('empty-db-password', $lc, true));

$sqlite = EnvFile::parse("APP_ENV=production\nAPP_DEBUG=false\nAPP_KEY=base64:abc\nAPP_URL=https://example.com\nSESSION_SECURE_COOKIE=true\nLOG_LEVEL=warning\nDB_CONNECTION=sqlite\nQUEUE_CONNECTION=redis\n");
check('healthy sqlite production has no findings', Doctor::check($sqlite) === []);

// Non-Laravel base64 info
$plainKey = EnvFile::parse("APP_ENV=local\nAPP_KEY=some-plain-key\nDB_CONNECTION=sqlite\n");
check('plain app key is info only', in_array('app-key-format', codes(Doctor::check($plainKey)), true));

echo "\n{$passed} passed, {$failed} failed\n";
exit($failed === 0 ? 0 : 1);
