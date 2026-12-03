<?php

declare(strict_types=1);

namespace App\Problems\Data;

use App\Support\ActorReference;
use Spatie\LaravelData\Dto;

/**
 * The agent a problem goes to, checked, with the session it is expected to run; a new agent runs none yet.
 */
final class ProblemRecipient extends Dto
{
    public function __construct(
        public readonly ActorReference $actor,
        public readonly string|null $expectedSessionId,
    ) {}
}
