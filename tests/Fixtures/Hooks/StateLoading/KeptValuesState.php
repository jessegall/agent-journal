<?php

declare(strict_types=1);

namespace Tests\Fixtures\Hooks\StateLoading;

use App\States\Contracts\Work\FinishingState;
use App\States\AgentState;
use Tests\Fixtures\Hooks\Counting\CountedValues;
use Tests\Fixtures\Hooks\States\FinishedSubjects;
use Tests\Fixtures\Web\Types\BookcaseStatus;

/**
 * A state that keeps one value of every kind a state may keep, beside a collaborator it is given and never keeps.
 */
final class KeptValuesState extends AgentState implements FinishingState
{
    private bool $isOpen = true;

    private CountedValues $counted;

    private readonly string $subject;

    private readonly int $number;

    private readonly BookcaseStatus $bookcase;

    /**
     * @var list<string>
     */
    private readonly array $names;

    public function __construct(KeptValuesStart $start, private readonly FinishedSubjects $hasFinished)
    {
        $this->subject = $start->subject;
        $this->number = $start->number;
        $this->bookcase = $start->bookcase;
        $this->names = $start->names;
        $this->counted = new CountedValues();
    }

    public function isFinished(): bool
    {
        return ! $this->isOpen || $this->hasFinished->has($this->subject);
    }


    public function close(): void
    {
        $this->isOpen = false;
        $this->counted = new CountedValues($this->counted->count + $this->number + count($this->names));
    }

    public function bookcase(): BookcaseStatus
    {
        return $this->bookcase;
    }

    public function finished(): FinishedSubjects
    {
        return $this->hasFinished;
    }
}
