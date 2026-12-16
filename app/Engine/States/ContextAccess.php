<?php

declare(strict_types=1);

namespace App\Engine\States;

/**
 * Who may read the context lines a hook reply gives an agent: the members of every subject a line came from, the agent
 * alone, or nobody when a line came from a source the journal cannot vouch for.
 */
final readonly class ContextAccess
{
    /**
     * @param  list<string>  $subjects  the subjects, such as inbox:<id>, whose members may read the lines
     * @param  bool  $isActorOnly  whether only the agent itself may read the lines
     * @param  bool  $isUnavailable  whether nobody may read the lines
     */
    public function __construct(
        public array $subjects = [],
        public bool $isActorOnly = false,
        public bool $isUnavailable = false,
    ) {}

    /**
     * Access to lines nobody may read, for a source no rule covers.
     */
    public static function closed(): self
    {
        return new self(isUnavailable: true);
    }

    /**
     * The access that holds for these lines and the other's together: the readers both allow.
     */
    public function including(self $other): self
    {
        $allSubjects = [
            ...$this->subjects,
            ...$other->subjects,
        ];

        $subjects = array_values(array_unique($allSubjects));
        $isActorOnly = $this->isActorOnly || $other->isActorOnly;
        $isUnavailable = $this->isUnavailable || $other->isUnavailable;

        return new self($subjects, $isActorOnly, $isUnavailable);
    }
}
