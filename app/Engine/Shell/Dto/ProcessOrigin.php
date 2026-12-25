<?php

declare(strict_types=1);

namespace App\Engine\Shell\Dto;

/**
 * Where a process came from: whose it is and what it is shown with, such as the inbox its run works in.
 */
final readonly class ProcessOrigin
{
    /**
     * @param  string  $actorId
     * @param  string  $subject
     * @param  list<string>  $addedSubjects  what else had reached its turn when it was started
     */
    public function __construct(public string $actorId, public string $subject, public array $addedSubjects = []) {}

    /**
     * Everything the process counts for, what it is shown with first.
     *
     * @return list<string>
     */
    public function subjects(): array
    {
        return [$this->subject, ...$this->addedSubjects];
    }
}
