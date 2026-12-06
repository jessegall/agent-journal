<?php

declare(strict_types=1);

namespace Tests\Fixtures\Bus\Routines;

use App\Bus\Routines\ActionIdentity;
use App\Bus\Routines\Models\RoutineRun;
use App\Bus\Routines\RoutineRegistry;
use App\Bus\Routines\RoutineType;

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

    private bool $canDescribe = false;

    public function register(RoutineRegistry $registry): void
    {
        $registry->inputCodec(SlotInput::class, 1, SlotInputV1::class);
        $registry->action('slot-available', 1, SlotAvailable::class, SlotInputV1::class, HandleSlotAvailable::class, 'bool');
        $registry->action('describe-slot', 1, DescribeSlot::class, SlotAvailabilityV1::class, HandleDescribeSlot::class, 'string');
        $registry->routine('check-slot', 1, CheckSlotRoutine::class, SlotInput::class, 'string');
    }

    public function ready(): RoutineRun
    {
        $type = new RoutineType('check-slot', 1);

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
