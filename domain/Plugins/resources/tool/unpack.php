<?php

declare(strict_types=1);

// Writes the files of a plugin, as JSON on the input with each file's content in base64 by its path, below this folder.
foreach (json_decode((string) stream_get_contents(STDIN), true) as $path => $content) {
    $folder = dirname($path);

    if (! is_dir($folder)) {
        mkdir($folder, recursive: true);
    }

    file_put_contents($path, base64_decode($content));
}
