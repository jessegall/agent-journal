<?php

declare(strict_types=1);

$status = json_decode((string) file_get_contents($argv[1]), true, flags: JSON_THROW_ON_ERROR);

echo $status['step'];
