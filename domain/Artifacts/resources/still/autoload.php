<?php

declare(strict_types=1);

/**
 * Loads the classes the scripts of this folder use, which stand side by side in the image.
 */
spl_autoload_register(static function (string $class): void {
    require __DIR__.'/src/'.substr($class, strrpos($class, '\\') + 1).'.php';
});
