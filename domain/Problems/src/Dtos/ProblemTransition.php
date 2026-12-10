<?php

declare(strict_types=1);

namespace Domain\Problems\Dtos;

use Domain\Problems\Enums\ProblemTransitionType;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Dto;

/**
 * One change the browser replays in order: its type and the safe label it shows; a change of preferences names no
 * problem and carries no label.
 *
 * @deprecated
 */
final class ProblemTransition extends Dto
{
    /**
     * The most characters a label keeps.
     */
    public const int LABEL_MAXIMUM = 200;

    public function __construct(
        #[Ulid]
        public readonly string|null $problemId,
        public readonly ProblemTransitionType $type,
        public readonly string|null $label = null,
    ) {}
}
