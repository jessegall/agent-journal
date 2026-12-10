<?php

declare(strict_types=1);

namespace Domain\Problems\Events;

use Domain\Problems\Concerns\ChangesProblemList;
use Domain\Problems\Contracts\ProblemTransitionEvent;
use Domain\Problems\Dtos\ProblemTransition;
use Domain\Problems\Enums\ProblemTransitionType;

/**
 * An occurrence was opened, observed anew, repaired, closed or handed to an agent; the transition says which, and
 * the title is the problem's own safe title.
 *
 * @deprecated
 */
final readonly class ProblemChanged implements ProblemTransitionEvent
{
    use ChangesProblemList;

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
        $label = $this->type->isAnnounced() ? $this->title : null;

        return new ProblemTransition($this->problemId, $this->type, $label);
    }
}
