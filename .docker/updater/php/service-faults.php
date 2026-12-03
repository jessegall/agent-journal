<?php

declare(strict_types=1);

/*
 * Prints each service of the installation that is not as it should be, one tab-separated line each: its name, service
 * or step, and the code of what is wrong. Arguments: the compose configuration file, the container list file, the
 * supervisor's state folder and its tries. A malformed probe fails.
 */

require __DIR__.'/service-status.php';

foreach (readServices($argv[1], $argv[2], $argv[3], $argv[4], (int) $argv[5]) as $row) {
    if ($row['state'] === 'failing') {
        echo "{$row['name']}\t{$row['type']}\t{$row['code']}\n";
    }
}
