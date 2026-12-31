<?php

declare(strict_types=1);

use App\Engine\Extensions\Fit\Trial\MissingCallFinder;
use Illuminate\Filesystem\Filesystem;

/*
 * Tries the extension of standard input: loads each of its classes and looks for calls of what the journal no longer
 * has. It boots no application, so nothing but the extension's own classes can stop it.
 */

$input = json_decode((string) stream_get_contents(STDIN), true, flags: JSON_THROW_ON_ERROR);
$loader = require $input['base'].'/vendor/autoload.php';

foreach ([...$input['others'], ...$input['folders']] as $namespace => $folder) {
    $loader->addPsr4($namespace, $folder);
}

$files = new Filesystem();
$finder = new MissingCallFinder($input['base'], $files);

foreach ($input['folders'] as $namespace => $folder) {
    // Files that are not here are no fault of the code: the journal says so when it registers them.
    if (! $files->isDirectory($folder)) {
        continue;
    }

    $found = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($folder, FilesystemIterator::SKIP_DOTS));

    foreach ($found as $file) {
        if ($file->getExtension() !== 'php') {
            continue;
        }

        $class = $namespace.str_replace('/', '\\', substr($file->getPathname(), strlen($folder) + 1, -4));

        try {
            class_exists($class) || interface_exists($class) || trait_exists($class);
        } catch (Throwable $thrown) {
            echo 'FAULT '.str_replace("\n", ' ', $thrown->getMessage())."\n";

            continue;
        }

        foreach ($finder->missingIn($files->get($file->getPathname())) as $missing) {
            echo "FAULT {$missing}\n";
        }
    }
}
