<?php

declare(strict_types=1);

namespace Domain\Machines\Http\Resolvers;

use App\Engine\Health\AgentActivityReader;
use App\Http\Data\Health\AgentActivityData;
use App\Http\Health\AgentActivityPage;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Machines\Http\Requests\MachineShowRequest;
use Override;

/**
 * What the agents do on the machine of the address.
 *
 * @implements PageResolver<AgentActivityData>
 */
final readonly class MachineActivityResolver implements PageResolver
{
    public function __construct(
        private MachineShowRequest $request,
        private AgentActivityReader $activity,
        private AgentActivityPage $page,
    ) {}

    /**
     * One page of the agents, the busiest first.
     */
    #[Override]
    public function resolve(): AgentActivityData
    {
        $machine = $this->request->machine();

        return $this->page->of($this->activity->ofMachine($machine->id, $machine->actor_id));
    }
}
