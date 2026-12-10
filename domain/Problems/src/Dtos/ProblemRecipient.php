<?php

declare(strict_types=1);

namespace Domain\Problems\Dtos;

use App\Actors\ActorReference;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Dto;

/**
 * The agent a problem goes to, checked, with the session it is expected to run; a new agent runs none yet.
 *
 * @deprecated
 */
final class ProblemRecipient extends Dto
{
    public function __construct(
        public readonly ActorReference $actor,
        #[Ulid]
        public readonly string|null $expectedSessionId = null,
    ) {}
}
