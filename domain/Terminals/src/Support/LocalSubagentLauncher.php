<?php

declare(strict_types=1);

namespace Domain\Terminals\Support;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Drivers\WebAccessReader;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Enums\DriverRunType;
use App\Engine\Sessions\Models\DriverRun;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentContract;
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
        private SubagentLoginKey $loginKeys,
        private WebAccessReader $webAccess,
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
        $tokenHash = DriverRun::hashOf($token);
        $workingFolder = $project->folderLocation->filterNot(static fn (): bool => $isInCopy);

        $created = $this->commands->dispatch(new CreateDriverRunCommand(
            $agentActorId,
            $inboxId,
            $tokenHash,
            $provider->relayDriver(),
            DriverRunType::Terminal,
            workingFolder: $workingFolder,
        ));

        $run = DriverRun::query()->whereKey($created->id)->firstOrFail();

        return new OpenedLocalRun($run, $token);
    }

    /**
     * Hands the start to the waiter beside the parent's terminal, in the transaction that makes the subagent's run, so
     * neither is there without the other.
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
        Option $previousRunId = new None(),
    ): void {
        $agent = $this->agents->findFirst(AgentFilters::forActors($chat->agent_actor_id))->get();

        $values = TerminalSubagentStartData::builder()
            ->session(strtolower($start->run->id))
            ->token($start->token)
            ->driver($provider->key())
            ->driverLabel($provider->label())
            ->model($agent->model->key())
            ->effort($agent->effort->key())
            ->skipFlag($provider->skipFlagWhen($chat->skips_permissions)->getOrElse(''))
            ->webFlag($provider->webFlagWhen($this->webAccess->allowsWeb($chat->agent_actor_id))->getOrElse(''))
            ->branch($chat->copy_branch->getOrElse(''))
            ->startBranch($this->branchOfParent($chat)->getOrElse(''))
            ->previousRun($previousRunId->map(strtolower(...))->getOrElse(''))
            ->loginKey(new Some($this->loginKeys->of($start->run->id)))
            ->build();

        foreach ($chat->parent_actor_id as $parentActorId) {
            $this->queue->add($parentActorId, $start->run->id, $values);
        }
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

    /**
     * The branch the parent of the subagent works on, as its driver last reported it.
     *
     * @param  TerminalChat  $chat
     * @return Option<string>
     */
    private function branchOfParent(TerminalChat $chat): Option
    {
        return $chat->parent_actor_id
            ->flatMap(fn (string $parentActorId): Option => $this->agents->findFirst(AgentFilters::forActors($parentActorId)))
            ->flatMap(static fn (AgentContract $parent): Option => $parent->branch);
    }
}
