<?php

declare(strict_types=1);

namespace Domain\Terminals\Support;

use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Models\DriverRun;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Projects\Contracts\ProjectContract;
use Domain\Terminals\Data\TerminalAgentStartData;
use Domain\Terminals\Dto\OpenedLocalRun;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Resources\TerminalChatResource;
use Illuminate\Support\Str;

/**
 * Has the terminal of a parent start its child agent on the user's machine, without a window.
 */
final readonly class LocalAgentLauncher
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
        private TerminalRunStarter $runs,
        private LocalAgentQueue $queue,
        private AgentLoginKey $loginKeys,
    ) {}

    /**
     * Opens the run the child agent's hooks and tools report to, on the provider's headless driver.
     *
     * @param  string  $actorId
     * @param  string  $inboxId
     * @param  ProjectContract  $project
     * @param  AccountProvider  $provider
     * @param  bool  $isInCopy
     * @param  Option<string>  $executionHost
     * @return OpenedLocalRun
     */
    public function openRun(
        string $actorId,
        string $inboxId,
        ProjectContract $project,
        AccountProvider $provider,
        bool $isInCopy,
        Option $executionHost = new None(),
    ): OpenedLocalRun {
        $token = Str::random(self::TOKEN_LENGTH);
        $tokenHash = DriverRun::hashOf($token);
        $driver = $provider->relayDriver();

        $run = $this->runs->start($actorId, $inboxId, $tokenHash, $driver, $project, $isInCopy, $executionHost);

        return new OpenedLocalRun($run, $token);
    }

    /**
     * Hands the start to the waiter beside the parent's terminal, in the transaction that makes the child agent's run,
     * so neither is there without the other.
     *
     * @param  TerminalChat  $chat
     * @param  OpenedLocalRun  $start
     * @param  AccountProvider  $provider
     * @param  ProjectContract  $project
     * @param  Option<string>  $previousRunId  the run whose session it goes on with
     * @return void
     */
    public function launch(
        TerminalChat $chat,
        OpenedLocalRun $start,
        AccountProvider $provider,
        ProjectContract $project,
        Option $previousRunId = new None(),
    ): void {
        $values = $this->startData($chat->asResource(), $start, $provider, $previousRunId)
            ->withExtraFiles($project->alsoSend);

        foreach ($chat->parent_actor_id as $parentActorId) {
            $this->queue->add($parentActorId, $start->run->id, $values);
        }
    }

    /**
     * The values the headless driver needs to open the run.
     *
     * @param  TerminalChatResource  $chat
     * @param  OpenedLocalRun  $start
     * @param  AccountProvider  $provider
     * @param  Option<string>  $previousRunId
     * @return TerminalAgentStartData
     */
    public function startData(
        TerminalChatResource $chat,
        OpenedLocalRun $start,
        AccountProvider $provider,
        Option $previousRunId = new None(),
    ): TerminalAgentStartData {
        $agent = $this->agents->findFirst(AgentFilters::forActors($chat->agentActorId))->get();

        return TerminalAgentStartData::builder()
            ->session(strtolower($start->run->id))
            ->token($start->token)
            ->driver($provider->key())
            ->driverLabel($provider->label())
            ->model($agent->model->key())
            ->effort($agent->effort->key())
            ->skipFlag($provider->skipFlagWhen($chat->skipsPermissions))
            ->branch($chat->copyBranch)
            ->startBranch($this->branchOfParent($chat))
            ->previousRun($previousRunId->map(strtolower(...))->getOrElse(''))
            ->loginKey(new Some($this->loginKeys->of($start->run->id)))
            ->build();
    }

    /**
     * The branch for a copy of the project of the agent's own, by its name.
     */
    public static function branchFor(string $name, string $actorId): string
    {
        $slug = Str::substr(Str::slug($name), 0, self::BRANCH_NAME_LIMIT);
        $mark = strtolower(substr($actorId, -self::BRANCH_MARK_LENGTH));

        return "journal/{$slug}-{$mark}";
    }

    /**
     * The branch the parent of the child agent works on, as its driver last reported it.
     *
     * @param  TerminalChatResource  $chat
     * @return Option<string>
     */
    private function branchOfParent(TerminalChatResource $chat): Option
    {
        return $chat->parentActorId
            ->flatMap(
                fn (string $parentActorId): Option => $this->agents->findFirst(AgentFilters::forActors($parentActorId)),
            )
            ->flatMap(static fn (AgentContract $parent): Option => $parent->branch);
    }
}
