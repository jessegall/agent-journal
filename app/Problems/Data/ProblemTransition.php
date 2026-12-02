<?php

declare(strict_types=1);

namespace App\Problems\Data;

use App\Problems\Enums\ProblemTransitionType;
use Spatie\LaravelData\Dto;

/**
 * One change the browser replays in order: its type and the safe label it shows; a change of preferences names no
 * problem and carries no label.
 */
final class ProblemTransition extends Dto
{
    /**
     * The most characters a label keeps.
     */
    public const int LABEL_MAXIMUM = 200;

    public function __construct(
        public readonly string|null $problemId,
        public readonly ProblemTransitionType $type,
        public readonly string $label,
    ) {}
}
