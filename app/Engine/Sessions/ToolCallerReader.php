<?php

declare(strict_types=1);

namespace App\Engine\Sessions;

use App\Engine\Options\Option;
use App\Engine\Sessions\Contracts\DriverRunContract;
use App\Engine\Sessions\Enums\DriverRunType;
use App\Engine\States\Contracts;
use App\Engine\States\Dto\ToolCaller;
use Override;

/**
 * Reads which run an actor has open, for the rules about its next tool.
 */
final readonly class ToolCallerReader implements Contracts\ToolCallerReader
{
    public function __construct(private DriverRunStore $runs) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function callerOf(string $actorId): Option
    {
        return $this->runs->findFirst(DriverRunFilters::byActors($actorId)->open())->map(self::callerIn(...));
    }

    /**
     * The caller whose tools the run holds.
     */
    private static function callerIn(DriverRunContract $run): ToolCaller
    {
        return ToolCaller::ofRun($run->id, $run->type->is(DriverRunType::Terminal));
    }
}
