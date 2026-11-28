<?php

declare(strict_types=1);

namespace App\Problems\Values;

/**
 * One change the browser replays in order: its type and the safe label it shows; a change of preferences names no
 * problem.
 */
final readonly class ProblemTransition
{
    public function __construct(
        public ?string $problemId,
        public string $type,
        public string $label,
    ) {}
}
