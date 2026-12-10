<?php

declare(strict_types=1);

namespace App\Setups\Events;

use App\Http\Contracts\ListSubjectFact;
use App\Http\Dtos\ListSubject;
use App\Http\Enums\PageData;
use App\Http\Navigation\Contracts\LiveValueChanged;

/**
 * An owner's run of a setup changed: it was offered, moved to another step, set aside, restarted or finished.
 *
 * @deprecated
 */
final readonly class SetupChanged implements ListSubjectFact, LiveValueChanged, SetupEvent
{
    public function __construct(
        public string $runId,
        public int $revision,
    ) {}

    /**
     * The open pages of this run alone, so a device on another setup does no work.
     */
    public function eventName(): string
    {
        return PageData::SetupRun->eventNameFor($this->runId);
    }

    /**
     * @return array<string, never>
     */
    public function deliveredProps(): array
    {
        return [];
    }

    /**
     * The list of setups, which shows each run's step.
     */
    public function listSubjects(): iterable
    {
        yield ListSubject::of(PageData::SetupRun);
    }
}
