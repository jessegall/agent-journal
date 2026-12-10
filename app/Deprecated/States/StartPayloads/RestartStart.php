<?php

declare(strict_types=1);

namespace App\Deprecated\States\StartPayloads;

use App\Deprecated\States\Contracts\StartPayload;
use App\Deprecated\States\Data\StackTarget;
use Carbon\CarbonImmutable;

/**
 * What a restart state starts from: the session it stops, its restart, the turn it waits on and when that turn's run
 * is ended if it has not ended by itself.
 *
 * @deprecated
 */
final readonly class RestartStart implements StartPayload
{
    public function __construct(
        public StackTarget $target,
        public string $restartId,
        public string $turnId,
        public CarbonImmutable $killDueAt,
    ) {}
}
