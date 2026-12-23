<?php

declare(strict_types=1);

namespace Domain\Terminals\Support;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Options\Option;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Enums\DriverRunType;
use App\Engine\Sessions\Models\DriverRun;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Projects\Contracts\ProjectContract;
use Domain\Terminals\Data\TerminalSubagentStartData;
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

    /**
     * The most characters of an agent's name in the branch of its copy.
     */
    private const int BRANCH_NAME_LIMIT = 40;

    /**
     * How many characters of an agent's id keep the branches of two with the same name apart.
     */
    private const int BRANCH_MARK_LENGTH = 6;

    public function __construct(
        private AgentsApi $agents,
        private CommandBus $commands,
        private LocalSubagentQueue $queue,
    ) {}

    /**
     * Opens the run the subagent's hooks and tools report to, on the provider's headless driver. Of one that works in a
     * copy of the project the folder is known once its driver starts there.
     */
    public function openRun(
        string $agentActorId,
        string $inboxId,
        ProjectContract $project,
        AccountProvider $provider,
        bool $isInCopy,
    ): OpenedLocalRun {
        $token = Str::random(self::TOKEN_LENGTH);

        $created = $this->commands->dispatch(new CreateDriverRunCommand(
            $agentActorId,
            $inboxId,
            DriverRun::hashOf($token),
            $provider->relayDriver(),
            DriverRunType::Terminal,
            workingFolder: $project->folderLocation->filterNot(static fn (): bool => $isInCopy),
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
     * @param  Option<string>  $previousRunId  the run whose session it goes on with
     * @return void
     */
    public function launch(
        TerminalChat $chat,
        OpenedLocalRun $start,
        AccountProvider $provider,
        Option $previousRunId,
    ): void {
        $agent = $this->agents->findMany(AgentFilters::forActors($chat->agent_actor_id))->sole();

        $values = TerminalSubagentStartData::from([
            'session' => strtolower($start->run->id),
            'token' => $start->token,
            'driver' => $provider->key(),
            'driverLabel' => $provider->label(),
            'model' => $agent->model->value,
            'effort' => $agent->effort->value,
            'skipFlag' => $provider->skipFlagWhen($chat->skips_permissions)->getOrElse(''),
            'branch' => $chat->copy_branch->getOrElse(''),
            'previousRun' => $previousRunId->map(strtolower(...))->getOrElse(''),
        ]);

        $chat->getConnection()->afterCommit(fn () => $chat->parent_actor_id->forAll(
            fn (string $parentActorId) => $this->queue->add($parentActorId, $values),
        ));
    }

    /**
     * The branch for a copy of the project of the agent's own, by its name.
     */
    public static function branchFor(string $name, string $agentActorId): string
    {
        $slug = Str::limit(Str::slug($name), self::BRANCH_NAME_LIMIT, '');
        $mark = strtolower(substr($agentActorId, -self::BRANCH_MARK_LENGTH));

        return "journal/{$slug}-{$mark}";
    }
}
