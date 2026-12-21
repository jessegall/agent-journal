<?php

declare(strict_types=1);

namespace Domain\Terminals\Support;

use App\Drivers\Contracts\TerminalProcessQueue;
use App\Drivers\Data\TerminalSubagentStartData;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Options\Option;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Enums\DriverRunType;
use App\Engine\Sessions\Models\DriverRun;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Projects\Contracts\ProjectContract;
use Domain\Terminals\Dto\OpenedLocalRun;
use Domain\Terminals\Models\TerminalChat;
use Illuminate\Support\Str;

/**
 * Has the terminal of a parent start its subagent on the user's machine, without a window.
 */
final readonly class LocalSubagentLauncher
{
    /**
     * The token length.
     */
    private const int TOKEN_LENGTH = 64;

    public function __construct(
        private AgentsApi $agents,
        private CommandBus $commands,
        private TerminalProcessQueue $queue,
    ) {}

    /**
     * Opens the run the subagent's hooks and tools report to.
     */
    public function openRun(
        string $agentActorId,
        string $inboxId,
        ProjectContract $project,
        AccountProvider $provider,
    ): OpenedLocalRun {
        $token = Str::random(self::TOKEN_LENGTH);

        $created = $this->commands->dispatch(new CreateDriverRunCommand(
            $agentActorId,
            $inboxId,
            DriverRun::hashOf($token),
            $provider->terminalDriver(),
            DriverRunType::Terminal,
            workingFolder: $project->folderLocation,
        ));

        return new OpenedLocalRun(DriverRun::query()->whereKey($created->id)->firstOrFail(), $token);
    }

    /**
     * Hands the start to the waiter beside the parent's terminal once everything is saved, so the subagent never reports
     * to a run that is not there yet.
     *
     * @param  TerminalChat  $chat
     * @param  OpenedLocalRun  $start
     * @param  AccountProvider  $provider
     * @param  bool  $isWriter
     * @param  Option<string>  $previousRunId  the run whose session it goes on with
     * @return void
     */
    public function launch(
        TerminalChat $chat,
        OpenedLocalRun $start,
        AccountProvider $provider,
        bool $isWriter,
        Option $previousRunId,
    ): void {
        $agent = $this->agents->findMany(AgentFilters::forActors($chat->agent_actor_id))->sole();

        $values = new TerminalSubagentStartData(
            strtolower($start->run->id),
            $start->token,
            $provider->key(),
            $provider->label(),
            $agent->model->value,
            $agent->effort->value,
            $provider->skipFlagWhen($chat->skips_permissions)->getOrElse(''),
            $isWriter ? 'copy' : 'project',
            $previousRunId->map(strtolower(...))->getOrElse(''),
        );

        $chat->getConnection()->afterCommit(fn () => $chat->parent_actor_id->forAll(
            fn (string $parentActorId) => $this->queue->addSubagent($parentActorId, $values),
        ));
    }
}
