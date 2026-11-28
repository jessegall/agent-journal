<?php

declare(strict_types=1);

namespace App\Bus\Values;

use App\Bus\Contracts\AnswerOrigin;
use App\Bus\Contracts\ChildOperation;

/**
 * A child command an attempt runs at its end, bound to its admitted scopes, with the producer that declared it and its
 * place in the attempt.
 */
final readonly class QueuedCommand
{
    public function __construct(public AnswerOrigin $origin, public ChildOperation $child, public int $sequence) {}
}
