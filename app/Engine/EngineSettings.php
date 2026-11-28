<?php

declare(strict_types=1);

namespace App\Engine;

/**
 * The engine settings of config/journal.php (engine), read once.
 */
final readonly class EngineSettings
{
    public function __construct(
        public string $connection,
        public int $lockKey,
        public int $passBudgetMilliseconds,
        public int $commandBudgetMilliseconds,
        public int $batchSize,
        public int $loopTimeoutSeconds,
    ) {}
}
