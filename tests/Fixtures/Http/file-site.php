<?php

declare(strict_types=1);

/*
 * A site that gives a file: the bytes FILE_BYTES names at any address, or, at /large, a file it says is larger than a
 * tool may be.
 */
if (parse_url((string) $_SERVER['REQUEST_URI'], PHP_URL_PATH) === '/large') {
    header('Content-Length: 500000001');
    echo str_repeat('a', 4096);

    return;
}

echo getenv('FILE_BYTES');
