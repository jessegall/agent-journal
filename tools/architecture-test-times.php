<?php

declare(strict_types=1);

/*
 * Prints the ten slowest tests of one or more JUnit timing logs, slowest first:
 *   php tools/architecture-test-times.php <log> [<log>...]
 */

if (! isset($argv[1])) {
    fwrite(STDERR, "Usage: php tools/architecture-test-times.php <log> [<count>]\n");

    exit(1);
}

$log = $argv[1];
$count = (int) ($argv[2] ?? 10);
$cases = [];

foreach (simplexml_load_file($log)->xpath('//testcase') ?: [] as $case) {
    $cases[(string) $case['class'].'::'.(string) $case['name']] = (float) $case['time'];
}

arsort($cases);

foreach (array_slice($cases, 0, $count, true) as $name => $seconds) {
    printf("%7.2fs  %s\n", $seconds, $name);
}
