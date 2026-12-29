<?php

declare(strict_types=1);

namespace Domain\Machines\Http\Requests;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Http\Requests\SettingRequest;
use Domain\Machines\Models\Machine;
use Illuminate\Container\Attributes\Scoped;

/**
 * Opens the page of one of the user's machines.
 */
#[Scoped]
final class MachineShowRequest extends SettingRequest
{
    /**
     * The machine of the address; not found when it is not the user's.
     */
    public function machine(): Machine
    {
        return once($this->findMachine(...));
    }

    /**
     * The machine among the user's own, also once both its rights are off: its page is where they go on again.
     */
    private function findMachine(): Machine
    {
        $actor = $this->container->make(CurrentActor::class)->actor();

        return Machine::query()->forActor($actor)->findOrFail((string) $this->route('machine'));
    }
}
