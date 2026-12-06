<?php

declare(strict_types=1);

namespace Tests\Fixtures\Bus\Routines;

use App\Bus\Routines\ActionIdentity;
use App\Bus\Routines\Models\RoutineRun;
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

    public function register(RoutineRegistry $registry): void
    {
        $registry->inputCodec(SlotInput::class, 1, SlotInputV1::class);
        $registry->action('slot-available', 1, SlotAvailable::class, SlotInputV1::class, HandleSlotAvailable::class, 'bool');
        $registry->action('describe-slot', 1, DescribeSlot::class, SlotAvailabilityV1::class, HandleDescribeSlot::class, 'string');
        $registry->routine('check-slot', 1, CheckSlotRoutine::class, SlotInput::class, 'string');
    }

    public function registerWaits(RoutineRegistry $registry): void
    {
        $this->register($registry);
        $registry->inputCodec(SlotNotice::class, 1, SlotNoticeV1::class);
        $registry->action('read-slow-slot', 1, ReadSlowSlot::class, SlotInputV1::class, HandleReadSlowSlot::class, 'string');
        $registry->routine('wait-for-slot', 1, WaitForSlotRoutine::class, SlotInput::class, 'string');
        $registry->routine('read-slow-slot', 1, ReadSlowSlotRoutine::class, SlotInput::class, 'string');
        $registry->routine('undo-slot', 1, UndoSlotRoutine::class, SlotInput::class, 'void');
        $routine = new RoutineType('wait-for-slot', 1);
        $observe = new RoutineType('observe', 1);
        $registry->update($routine, $observe, SlotNotice::class, 'bool');
    }

    /**
     * @param Closure(ActionIdentity): void $work
     */
    public function holdSend(Closure $work): void
    {
        $this->afterSend = $work;
    }

    public function recordSlowCheck(ActionIdentity $identity): void
    {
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

    public function recordCheck(ActionIdentity $identity): void
    {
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
