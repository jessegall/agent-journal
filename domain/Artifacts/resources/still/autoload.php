<?php

declare(strict_types=1);

/**
 * Loads the classes the scripts of this folder use: their own stand side by side in the image, and those of the journal
 * under shared, each by its own path.
 */
spl_autoload_register(static function (string $class): void {
    $path = strtr($class, '\\', '/');

    require __DIR__.match (true) {
        str_starts_with($class, 'App\\') => '/shared/app'.substr($path, 3).'.php',
        str_starts_with($class, 'PhpOption\\') => "/shared/vendor/phpoption/phpoption/src/{$path}.php",
        default => '/src/'.basename($path).'.php',
    };
});
