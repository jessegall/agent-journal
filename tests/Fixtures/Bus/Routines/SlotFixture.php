<?php

declare(strict_types=1);

namespace Tests\Fixtures\Bus\Routines;

use App\Bus\Routines\ActionIdentity;
use App\Bus\Routines\Enums\ActionDirection;
use App\Bus\Routines\Exceptions\RoutineActionFailed;
use App\Bus\Routines\Models\RoutineRun;
use App\Bus\Routines\Routine;
use App\Bus\Routines\RoutineRegistry;
use App\Bus\Routines\RoutineType;
use Closure;

final class SlotFixture
{
    /**
     * @var list<ActionIdentity>
     */
    public array $checks = [];

    /**
     * @var list<ActionIdentity>
     */
    public array $descriptions = [];

    /**
     * @var list<ActionIdentity>
     */
    public array $slowChecks = [];

    /**
     * @var Closure(ActionIdentity): void|null
     */
    private Closure|null $afterSend = null;

    private bool $canDescribe = false;

    private bool $shouldInterruptPoll = false;

    private bool $shouldInterruptWait = false;

    private bool $shouldFailCleanup = false;

    public function register(RoutineRegistry $registry): void
    {
        $registry->inputCodec(SlotInput::class, 1, SlotInputV1::class);
        $registry->action('slot-available', 1, SlotAvailable::class, HandleSlotAvailable::class, 'bool', SlotInputV1::class);
        $registry->action('describe-slot', 1, DescribeSlot::class, HandleDescribeSlot::class, 'string', SlotAvailabilityV1::class);
        $registry->routine('check-slot', 1, CheckSlotRoutine::class, SlotInput::class, 'string');
    }

    public function registerWaits(RoutineRegistry $registry): void
    {
        $this->register($registry);
        $registry->inputCodec(SlotNotice::class, 1, SlotNoticeV1::class);
        $registry->action('read-slow-slot', 1, ReadSlowSlot::class, HandleReadSlowSlot::class, 'string', SlotInputV1::class);
        $registry->routine('wait-for-slot', 1, WaitForSlotRoutine::class, SlotInput::class, 'string');
        $registry->routine('read-slow-slot', 1, ReadSlowSlotRoutine::class, SlotInput::class, 'string');
        $registry->routine('undo-slot', 1, UndoSlotRoutine::class, SlotInput::class, 'void');
        $routine = new RoutineType('wait-for-slot', 1);
        $observe = new RoutineType('observe', 1);
        $registry->update($routine, $observe, SlotNotice::class, 'bool');
    }

    /**
     * @param class-string<Routine> $routine
     */
    public function registerTrace(RoutineRegistry $registry, string $routine): void
    {
        $this->registerWaits($registry);
        $registry->inputCodec(SlotPlan::class, 1, SlotPlanV1::class);
        $this->registerLeaves($registry);
        $registry->routine('poll-slot', 1, $routine, SlotPlan::class, 'int');
        $type = new RoutineType('poll-slot', 1);
        $observe = new RoutineType('observe', 1);
        $registry->update($type, $observe, SlotNotice::class, 'bool');
    }

    private function registerLeaves(RoutineRegistry $registry): void
    {
        $registry->leaf(PrepareSlot::class, SlotPlan::class, SlotProgress::class);
        $registry->leaf(WaitForSlot::class, SlotProgress::class, SlotProgress::class);
        $registry->leaf(PollSlot::class, SlotProgress::class, SlotProgress::class);
        $registry->leaf(SlotReceipt::class, SlotProgress::class, 'int');
    }

    /**
     * @param Closure(ActionIdentity): void $work
     */
    public function holdSend(Closure $work): void
    {
        $this->afterSend = $work;
    }

    public function interruptPoll(): void
    {
        $this->shouldInterruptPoll = true;
    }

    public function recordSlowCheck(ActionIdentity $identity): void
    {
        if ($this->shouldInterruptPoll) {
            $this->shouldInterruptPoll = false;

            throw SlotInterrupted::beforeDescription();
        }

        $this->slowChecks[] = $identity;

        if ($this->afterSend !== null) {
            ($this->afterSend)($identity);
        }
    }

    public function ready(string $name = 'check-slot'): RoutineRun
    {
        $type = new RoutineType($name, 1);

        return RoutineRun::prepare($type, 'slot:A', ['slot' => 'A']);
    }

    public function interruptWait(): void
    {
        $this->shouldInterruptWait = true;
    }

    public function reachWait(): void
    {
        if ($this->shouldInterruptWait) {
            $this->shouldInterruptWait = false;

            throw SlotInterrupted::beforeDescription();
        }
    }

    public function failCleanup(): void
    {
        $this->shouldFailCleanup = true;
    }

    public function recordCheck(ActionIdentity $identity): void
    {
        if ($this->shouldFailCleanup && $identity->direction === ActionDirection::Forward) {
            $this->shouldFailCleanup = false;

            throw RoutineActionFailed::withCode('cleanup_failed');
        }

        $this->checks[] = $identity;
    }

    public function recordDescription(ActionIdentity $identity): void
    {
        $this->descriptions[] = $identity;
    }

    public function reachDescription(): void
    {
        if ($this->canDescribe) {
            return;
        }

        $this->canDescribe = true;

        throw SlotInterrupted::beforeDescription();
    }
}
