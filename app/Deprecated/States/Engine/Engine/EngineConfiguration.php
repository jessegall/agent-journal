<?php

declare(strict_types=1);

namespace App\Deprecated\States\Engine\Engine;

use Illuminate\Container\Attributes\Config;
use Illuminate\Container\Attributes\Singleton;

/**
 * The engine settings of config/journal.php (engine), read once.
 *
 * @deprecated
 */
#[Singleton]
final readonly class EngineConfiguration
{
    public function __construct(
        #[Config('journal.engine.connection')]
        public string $connection,
        #[Config('journal.engine.lock_key')]
        public int $lockKey,
        #[Config('journal.engine.pass_budget_ms')]
        public int $passBudgetMilliseconds,
        #[Config('journal.engine.command_budget_ms')]
        public int $commandBudgetMilliseconds,
        #[Config('journal.engine.batch_size')]
        public int $batchSize,
        #[Config('journal.engine.loop_timeout_seconds')]
        public int $loopTimeoutSeconds,
    ) {}
}
