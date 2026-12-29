<?php

declare(strict_types=1);

namespace Domain\Machines\Support;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Actors\JournalOwners;
use Domain\Machines\Models\Machine;
use Illuminate\Database\Eloquent\Collection;

/**
 * The machines the viewer lists: their own, and for an owner of the journal all of them.
 */
final readonly class VisibleMachines
{
    private const int MOST = 100;

    public function __construct(private CurrentActor $current, private JournalOwners $owners) {}

    /**
     * By name, then by age.
     *
     * @return Collection<int, Machine>
     */
    public function read(): Collection
    {
        $actor = $this->current->actor();
        $machines = Machine::query()->known()->orderBy('name')->orderBy('id');

        if (! $this->owners->includes($actor)) {
            $machines->forActor($actor);
        }

        return $machines->limit(self::MOST)->get();
    }

    /**
     * Whether the machine is the viewer's own.
     */
    public function isOwn(Machine $machine): bool
    {
        return $machine->actor_id === $this->current->actor()->actorId();
    }
}
