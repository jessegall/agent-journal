<?php

declare(strict_types=1);

use Symfony\Component\Finder\Finder;
use Symfony\Component\Process\Process;
use Tests\Architecture\Support\ShippedMigrationList;

// Keep Pint's normal scope and rules, except for migrations whose bytes still match the shipped list.
$root = dirname(__DIR__, 2);
require $root.'/vendor/autoload.php';

$settings = json_decode(file_get_contents($root.'/pint.json'), true, flags: JSON_THROW_ON_ERROR);
$shipped = ShippedMigrationList::fromText(file_get_contents($root.'/'.ShippedMigrationList::PATH));
$files = Finder::create()->files()->in([$root.'/app', $root.'/database', $root.'/domain'])
    ->path('~(?:^|/)migrations/[^/]+\.php$~');
$unchanged = [];

foreach ($files as $file) {
    $path = $file->getPathname();

    if (! $shipped->names($path)) {
        continue;
    }

    $name = $file->getFilename();
    $matches = $shipped->matches($path, sha1_file($path));
    $unchanged[$name] = ($unchanged[$name] ?? true) && $matches;

    if ($matches) {
        $relative = substr($path, strlen($root) + 1);
        $settings['notPath'][] = '~^'.preg_quote($relative, '~').'$~';
    }
}

// With a directory argument, Pint resolves exclusions from that directory.
$settings['notName'] = [...($settings['notName'] ?? []), ...array_keys(array_filter($unchanged))];
$config = tempnam(sys_get_temp_dir(), 'journal-pint-');

if ($config === false) {
    throw new RuntimeException('Could not create the temporary Pint configuration.');
}

try {
    file_put_contents($config, json_encode($settings, JSON_THROW_ON_ERROR));
    $arguments = array_slice($_SERVER['argv'], 1);
    $pint = new Process([PHP_BINARY, $root.'/vendor/bin/pint', '--config='.$config, ...$arguments], $root);
    $pint->setTimeout(null);
    $status = $pint->run(static function (string $stream, string $output): void {
        fwrite($stream === Process::ERR ? STDERR : STDOUT, $output);
    });
} finally {
    unlink($config);
}

exit($status);
