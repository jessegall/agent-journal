<?php

declare(strict_types=1);

namespace App\Deprecated\Bus\Dtos;

use App\Deprecated\Bus\Contracts\ResultOrigin;
use App\Deprecated\States\AgentState;
use Spatie\LaravelData\Dto;

/**
 * A pending state an attempt pushes at its end, with the producer that gave it and its place in the attempt.
 *
 * @deprecated
 */
final class QueuedPush extends Dto
{
    public function __construct(
        public readonly ResultOrigin $origin,
        public readonly AgentState $state,
        public readonly int $sequence,
    ) {}
}
