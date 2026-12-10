<?php

declare(strict_types=1);

namespace App\Deprecated\Bus\Dtos;

use App\Deprecated\Bus\Contracts\ChildOperation;
use App\Deprecated\Bus\Contracts\ResultOrigin;
use Spatie\LaravelData\Dto;

/**
 * A child command an attempt runs at its end, bound to its admitted scopes, with the producer that declared it and its
 * place in the attempt.
 *
 * @deprecated
 */
final class QueuedCommand extends Dto
{
    public function __construct(
        public readonly ResultOrigin $origin,
        public readonly ChildOperation $child,
        public readonly int $sequence,
    ) {}
}
