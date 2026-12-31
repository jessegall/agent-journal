<?php

declare(strict_types=1);

namespace Domain\Delegation\Contracts;

use App\Engine\Domains\Contracts\DomainApi;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Delegation;
use Domain\Delegation\Data\DispatchedAgentData;
use Domain\Delegation\Enums\DispatchPlace;
use Illuminate\Container\Attributes\Bind;
use Illuminate\Container\Attributes\Scoped;

/**
 * The way other domains have an agent start a child agent.
 */
#[Scoped]
#[Bind(Delegation\DelegationApi::class)]
interface DelegationApi extends DomainApi
{
    /**
     * Starts a child agent of the agent that works now, with its work as the first message; refused outside a run of an
     * agent, and for one whose profile starts no other agent.
     *
     * @param  string  $profileId  what the child agent does and what it may use
     * @param  string  $role  what it is there for, such as Code reviewer
     * @param  string  $work
     * @param  Option<string>  $model  none for the model of the profile
     * @param  Option<string>  $effort  none for the effort of the profile
     * @param  Option<string>  $task  the task it gets; none for work that is no task
     * @param  Option<string>  $requestKey  the key under which the same request gives the same child agent; none for one
     *                                      that always starts another
     * @param  Option<DispatchPlace>  $startsIn  Docker to start it on the image of the profile or the default one, also
     *                                           when its parent works on a machine of the user; none for where the
     *                                           parent works
     * @return DispatchedAgentData
     */
    public function dispatchAgent(
        string $profileId,
        string $role,
        string $work,
        Option $model = new None(),
        Option $effort = new None(),
        Option $task = new None(),
        Option $requestKey = new None(),
        Option $startsIn = new None(),
    ): DispatchedAgentData;

    /**
     * Dispatches work from an event or job using the named parent's permissions, account access and place.
     *
     * @param  string  $parentActorId
     * @param  string  $profileId
     * @param  string  $role
     * @param  string  $work
     * @param  string  $requestKey  a stable key that finds the first dispatch for this parent, across runs
     * @param  Option<string>  $model
     * @param  Option<string>  $effort
     * @param  Option<string>  $task
     * @param  Option<DispatchPlace>  $startsIn
     * @param  Option<string>  $project  the id of the project it works in; none for that of the parent
     * @param  Option<string>  $commit  where its copy starts; none for where the parent stands
     * @return DispatchedAgentData
     */
    public function dispatchFor(
        string $parentActorId,
        string $profileId,
        string $role,
        string $work,
        string $requestKey,
        Option $model = new None(),
        Option $effort = new None(),
        Option $task = new None(),
        Option $startsIn = new None(),
        Option $project = new None(),
        Option $commit = new None(),
    ): DispatchedAgentData;
}
