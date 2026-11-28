<?php

declare(strict_types=1);

namespace App\Problems\Values;

use App\Problems\Enums\ProblemTransitionType;

/**
 * One change the browser replays in order: its type and the safe label it shows; a change of preferences names no
 * problem and carries no label.
 */
final readonly class ProblemTransition
{
    /**
     * The most characters a label keeps.
     */
    public const int LABEL_MAXIMUM = 200;

    public function __construct(
        public string|null $problemId,
        public ProblemTransitionType $type,
        public string $label,
    ) {}
}
