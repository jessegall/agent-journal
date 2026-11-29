<?php

declare(strict_types=1);

namespace App\Events\Problems;

use App\Problems\Contracts\ProblemTransitionEvent;
use App\Problems\Enums\ProblemTransitionType;
use App\Problems\Values\ProblemTransition;

/**
 * An occurrence was opened, observed anew, repaired, closed or handed to an agent; the transition says which, and
 * the title is the problem's own safe title.
 */
final readonly class ProblemChanged implements ProblemTransitionEvent
{
    public function __construct(
        public string $problemId,
        public ProblemTransitionType $type,
        public string $title,
    ) {}

    /**
     * The change, labelled with the title only when the pill announces it.
     */
    public function transition(): ProblemTransition
    {
        return new ProblemTransition($this->problemId, $this->type, $this->type->isAnnounced() ? $this->title : '');
    }
}
