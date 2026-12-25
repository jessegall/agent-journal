<?php

declare(strict_types=1);

/**
 * A server whose small response unpacks to 32 MB, which it sends packed also to who requests it as it is.
 */
header('Content-Type: application/octet-stream');
header('Content-Encoding: gzip');

echo gzencode(str_repeat("\0", 32 * 1024 ** 2), 9);
