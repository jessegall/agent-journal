<?php

declare(strict_types=1);

namespace Domain\Plans\Data;

use App\Http\Creation\Exceptions\MissingFields;
use Spatie\LaravelData\Optional;

final class PlanPhasePageTargetDataFields
{
    private string $planNumber;

    private string $planTitle;

    private string $number;

    private string $title;

    private int $finishedTasks;

    private int $cancelledTasks;

    private int $totalTasks;

    private bool $isCurrent;

    private bool $canRunChecks;

    private PhaseTaskPageData $tasks;

    private PhaseCheckData|Optional $checkReceipt;

    public function __construct()
    {
        $this->checkReceipt = Optional::create();
    }

    public function planNumber(string $number): self
    {
        $this->planNumber = $number;

        return $this;
    }

    public function planTitle(string $title): self
    {
        $this->planTitle = $title;

        return $this;
    }

    public function number(string $number): self
    {
        $this->number = $number;

        return $this;
    }

    public function title(string $title): self
    {
        $this->title = $title;

        return $this;
    }

    public function finishedTasks(int $tasks): self
    {
        $this->finishedTasks = $tasks;

        return $this;
    }

    public function cancelledTasks(int $tasks): self
    {
        $this->cancelledTasks = $tasks;

        return $this;
    }

    public function totalTasks(int $tasks): self
    {
        $this->totalTasks = $tasks;

        return $this;
    }

    public function isCurrent(bool $isCurrent): self
    {
        $this->isCurrent = $isCurrent;

        return $this;
    }

    public function canRunChecks(bool $canRunChecks): self
    {
        $this->canRunChecks = $canRunChecks;

        return $this;
    }

    public function tasks(PhaseTaskPageData $tasks): self
    {
        $this->tasks = $tasks;

        return $this;
    }

    public function checkReceipt(PhaseCheckData|Optional $receipt): self
    {
        $this->checkReceipt = $receipt;

        return $this;
    }

    public function finish(): PlanPhasePageTargetData
    {
        $this->assertNamed();
        $this->assertProgressKnown();

        return new PlanPhasePageTargetData(
            planNumber: $this->planNumber,
            planTitle: $this->planTitle,
            number: $this->number,
            title: $this->title,
            finishedTasks: $this->finishedTasks,
            cancelledTasks: $this->cancelledTasks,
            totalTasks: $this->totalTasks,
            isCurrent: $this->isCurrent,
            canRunChecks: $this->canRunChecks,
            tasks: $this->tasks,
            checkReceipt: $this->checkReceipt,
        );
    }

    private function assertNamed(): void
    {
        if (! isset($this->planNumber)) {
            throw MissingFields::forType(PlanPhasePageTargetData::class, 'planNumber');
        }

        if (! isset($this->planTitle)) {
            throw MissingFields::forType(PlanPhasePageTargetData::class, 'planTitle');
        }

        if (! isset($this->number)) {
            throw MissingFields::forType(PlanPhasePageTargetData::class, 'number');
        }

        if (! isset($this->title)) {
            throw MissingFields::forType(PlanPhasePageTargetData::class, 'title');
        }
    }

    private function assertProgressKnown(): void
    {
        if (! isset($this->finishedTasks)) {
            throw MissingFields::forType(PlanPhasePageTargetData::class, 'finishedTasks');
        }

        if (! isset($this->cancelledTasks)) {
            throw MissingFields::forType(PlanPhasePageTargetData::class, 'cancelledTasks');
        }

        if (! isset($this->totalTasks)) {
            throw MissingFields::forType(PlanPhasePageTargetData::class, 'totalTasks');
        }

        if (! isset($this->isCurrent)) {
            throw MissingFields::forType(PlanPhasePageTargetData::class, 'isCurrent');
        }

        if (! isset($this->canRunChecks)) {
            throw MissingFields::forType(PlanPhasePageTargetData::class, 'canRunChecks');
        }

        if (! isset($this->tasks)) {
            throw MissingFields::forType(PlanPhasePageTargetData::class, 'tasks');
        }
    }
}
