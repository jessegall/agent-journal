<?php

declare(strict_types=1);

namespace Domain\Scripts\Runs;

use App\Engine\Bus\Command;
use App\Engine\Reflection\Reflector;
use App\Engine\States\ContextLine;
use App\Engine\States\StateResponse;
use Domain\Scripts\Keywords\DenyKeyword;
use Domain\Scripts\Keywords\SendKeyword;

/**
 * What a step did, in a word a run's page shows: the command it gave, the store it set or cleared, a line or a refusal.
 */
final readonly class ScriptStepAction
{
    /**
     * The words for what the block gave at the step.
     */
    public static function of(mixed $given): string
    {
        return match (true) {
            $given instanceof Command => Reflector::of($given)->shortName(),
            $given instanceof StoreEdit => $given->action(),
            $given instanceof StateResponse => DenyKeyword::words(),
            $given instanceof ContextLine => SendKeyword::words(),
            default => 'NOTHING',
        };
    }
}
