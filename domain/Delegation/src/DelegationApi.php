<?php

declare(strict_types=1);

namespace Domain\Delegation;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Delegation\Commands\DispatchAgent\DispatchAgentCommand;
use Domain\Delegation\Data\DispatchAgentData;
use Domain\Delegation\Data\DispatchedAgentData;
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
    ): DispatchedAgentData {
        $unset = new Optional();

        $data = DispatchAgentData::new(
            $role,
            $work,
            $model->getOrElse($unset),
            $effort->getOrElse($unset),
            requestKey: $requestKey->getOrElse($unset),
            task: $task->getOrElse($unset),
        );

        return $this->commands->dispatch(new DispatchAgentCommand($profileId, $data));
    }
}
