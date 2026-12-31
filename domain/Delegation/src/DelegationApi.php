<?php

declare(strict_types=1);

namespace Domain\Delegation;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Delegation\Commands\DispatchAgent\DispatchAgentCommand;
use Domain\Delegation\Commands\DispatchFor\DispatchForCommand;
use Domain\Delegation\Data\DispatchAgentData;
use Domain\Delegation\Data\DispatchedAgentData;
use Domain\Delegation\Enums\DispatchPlace;
use Override;
use Spatie\LaravelData\Optional;

/**
 * Starts child agents for other domains.
 */
final readonly class DelegationApi implements Contracts\DelegationApi
{
    public function __construct(private CommandBus $commands) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function dispatchAgent(
        string $profileId,
        string $role,
        string $work,
        Option $model = new None(),
        Option $effort = new None(),
        Option $task = new None(),
        Option $requestKey = new None(),
        Option $startsIn = new None(),
    ): DispatchedAgentData {
        $data = self::dataFor($role, $work, $model, $effort, $task, $requestKey, $startsIn);

        return $this->commands->dispatch(new DispatchAgentCommand($profileId, $data));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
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
    ): DispatchedAgentData {
        $key = new Some($requestKey);
        $data = self::dataFor($role, $work, $model, $effort, $task, $key, $startsIn, $project, $commit);

        return $this->commands->dispatch(new DispatchForCommand($parentActorId, $profileId, $data));
    }

    /**
     * The validated inputs shared by dispatches from a live run or a queued job.
     *
     * @param  string  $role
     * @param  string  $work
     * @param  Option<string>  $model
     * @param  Option<string>  $effort
     * @param  Option<string>  $task
     * @param  Option<string>  $requestKey
     * @param  Option<DispatchPlace>  $startsIn
     * @param  Option<string>  $project
     * @param  Option<string>  $commit
     * @return DispatchAgentData
     */
    private static function dataFor(
        string $role,
        string $work,
        Option $model = new None(),
        Option $effort = new None(),
        Option $task = new None(),
        Option $requestKey = new None(),
        Option $startsIn = new None(),
        Option $project = new None(),
        Option $commit = new None(),
    ): DispatchAgentData {
        $unset = Optional::create();

        return DispatchAgentData::new(
            $role,
            $work,
            $model->getOrElse($unset),
            $effort->getOrElse($unset),
            requestKey: $requestKey->getOrElse($unset),
            task: $task->getOrElse($unset),
            commit: $commit->getOrElse($unset),
            project: $project->getOrElse($unset),
            startsIn: $startsIn->getOrElse(DispatchPlace::WhereParentWorks),
        );
    }
}
