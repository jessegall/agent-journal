<?php

declare(strict_types=1);

namespace Tests\Fixtures\Hooks\StateLoading;

use App\Deprecated\States\Contracts\Work\FinishingState;
use App\Deprecated\States\AgentState;
use Tests\Fixtures\Hooks\Counting\CountedValue;
use Tests\Fixtures\Hooks\States\FinishedSubjectList;
use Tests\Fixtures\Web\Types\BookcaseStatus;

/**
 * A state that keeps one value of every kind a state may keep, beside a collaborator it is given and never keeps.
 */
final class KeptValuesState extends AgentState implements FinishingState
{
    private bool $isOpen = true;

    private CountedValue $counted;

    private readonly string $subject;

    private readonly int $number;

    private readonly BookcaseStatus $bookcase;

    /**
     * @var list<string>
     */
    private readonly array $names;

    public function __construct(KeptValuesStart $start, private readonly FinishedSubjectList $hasFinished)
    {
        $this->subject = $start->subject;
        $this->number = $start->number;
        $this->bookcase = $start->bookcase;
        $this->names = $start->names;
        $this->counted = new CountedValue();
    }

    public function isFinished(): bool
    {
        return ! $this->isOpen || $this->hasFinished->has($this->subject);
    }


    public function close(): void
    {
        $this->isOpen = false;
        $this->counted = new CountedValue($this->counted->count + $this->number + count($this->names));
    }

    public function bookcase(): BookcaseStatus
    {
        return $this->bookcase;
    }

    public function finished(): FinishedSubjectList
    {
        return $this->hasFinished;
    }
}
