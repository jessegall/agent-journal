<?php

declare(strict_types=1);

/*
 * One walker of StaleRuleWalk: reads the project for the rules named as arguments and keeps what they need of each file.
 *   php tests/bin/walk-rules.php <rule class>...
 */

use Illuminate\Contracts\Console\Kernel;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorRegistry;
use Tests\Architecture\Engine\StaleRuleWalk;
use Tests\Support\ScanCache\FactCache;
use Tests\Support\ScanCache\ParsedTreeCache;

$root = dirname(__DIR__, 2);

require $root.'/vendor/autoload.php';

$application = require $root.'/bootstrap/app.php';
$application->make(Kernel::class)->bootstrap();

/**
 * @var list<class-string<CodeValidator<mixed>>> $rules
 */
$rules = array_slice($_SERVER['argv'] ?? [], 1);

CodeValidatorRegistry::warm($rules);

// Beside other walkers the index came first and holds every file: one parsed here means a file the index left out.
if (StaleRuleWalk::walkerCount() > 1 && FactCache::isShared() && ParsedTreeCache::parseCount() > 0) {
    fwrite(STDERR, ParsedTreeCache::parseCount()." files were not in the index.\n");

    exit(1);
}
