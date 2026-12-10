<?php

declare(strict_types=1);

namespace Domain\Problems\Dtos;

use Spatie\LaravelData\Dto;

/**
 * An existing agent the owner picked to help, with the session the picker showed it running; none when it ran none.
 *
 * @deprecated
 */
final class ProblemHelpRecipient extends Dto
{
    public function __construct(
        public readonly string $actorId,
        public readonly string|null $expectedSessionId = null,
    ) {}
}
