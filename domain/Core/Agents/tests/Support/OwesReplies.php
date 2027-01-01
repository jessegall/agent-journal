<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Support;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Options\None;
use App\Engine\Options\Some;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Commands\ReceiveHookCall\ReceiveHookCallCommand;
use App\Engine\Sessions\Enums\DriverRunType;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Settings\Settings;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use App\Engine\States\Enums\HookType;
use App\Engine\States\Models\ActorFrame;
use Domain\Core\Agents\Jobs\DeliverNotice;
use Domain\Core\Agents\Jobs\StartWithNotice;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\Resources\AgentResource;
use Domain\Core\Agents\States\ReplyDuringTurnState;
use Domain\Core\Inboxes\Commands\AddInboxMember\AddInboxMemberCommand;
use Domain\Core\Inboxes\Commands\ReadMessages\ReadMessagesCommand;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Override;

/**
 * An agent in an inbox with the user, for the tests of the answers it owes there.
 */
trait OwesReplies
{
    use SeedsAccounts;
    use SeedsInbox;

    private Actor $agent;

    private string $inboxId;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake([ReplyToMessage::class, DeliverNotice::class, StartWithNotice::class]);

        $this->agent = $this->agentActor();

        $this->inboxId = $this->openInbox('Talk', [$this->actor(), $this->agent])->id;
    }

    /**
     * Records that the agent read the message.
     */
    private function read(string $messageId): void
    {
        $command = new ReadMessagesCommand([$this->inboxId], [$messageId => 1]);

        $this->asActor($this->agent, fn (): mixed => $this->dispatch($command));
    }

    /**
     * Starts a turn of the agent in the inbox.
     */
    private function startTurn(): void
    {
        $this->startTurnIn($this->inboxId);
    }

    /**
     * Starts a turn of the agent in another inbox of the user.
     */
    private function startTurnElsewhere(DriverRunType $type = DriverRunType::Turn): void
    {
        $inbox = $this->openInbox('Elsewhere', [$this->actor(), $this->agent]);

        $this->startTurnIn($inbox->id, $type);
    }

    /**
     * Starts a turn of the agent in the given inbox.
     */
    private function startTurnIn(string $inboxId, DriverRunType $type = DriverRunType::Turn): void
    {
        $this->dispatch(
            new CreateDriverRunCommand(
                $this->agent->actorId(),
                $inboxId,
                DriverRun::hashOf(Str::random()),
                StreamJsonDriver::class,
                $type,
                workingFolder: None::create(),
            ),
        );
    }

    /**
     * Answers the message on purpose, as the agent.
     */
    private function answer(string $messageId): void
    {
        $this->asActor(
            $this->agent,
            fn (): mixed => $this->inboxes()->send($this->inboxId, 'The blue one.', new Some($messageId)),
        );
    }

    /**
     * What the agent's driver is answered for each of that many shell lines.
     *
     * @param  int  $count
     * @return list<HookDecision>
     */
    private function decisionsOfToolUses(int $count): array
    {
        return array_map(
            fn (): HookDecision => $this->listen(HookType::ToolRequested, ToolType::Shell)->decision,
            range(1, $count),
        );
    }

    /**
     * The answer to the agent's driver at the moment.
     *
     * @param  HookType  $moment
     * @param  ToolType  $toolType
     * @param  array<string, mixed>  $payload
     * @return HookResponse
     */
    private function listen(HookType $moment, ToolType $toolType, array $payload = []): HookResponse
    {
        $call = new HookCall($moment->value, $payload, $toolType);

        return $this->asActor(
            $this->agent,
            fn (): mixed => $this->dispatch(new ListenHookCommand($this->agent->actorId(), $call)),
        );
    }

    /**
     * Gives the agent a prompt through its open run, which keeps it.
     */
    private function receivePrompt(string $prompt): void
    {
        $call = new HookCall(HookType::PromptSubmitted->value, ['prompt' => $prompt], ToolType::Other);
        $runId = DriverRun::query()->forActors([$this->agent->actorId()])->sole()->id;

        $this->asActor($this->agent, fn (): mixed => $this->dispatch(new ReceiveHookCallCommand($runId, $call)));
    }

    /**
     * How many tools the agent may use before it answers.
     */
    private function limit(): int
    {
        return $this->app->make(Settings::class)->numberOf(ReplyDuringTurnState::TOOL_USES_BEFORE_REPLYING);
    }

    /**
     * Writes a message as the signed-in user; gives back its id.
     */
    private function write(): string
    {
        return $this->inboxes()->send($this->inboxId, 'Which one?')->id;
    }

    /**
     * Writes a message as another agent of the inbox; gives back its id.
     */
    private function writeAsAgent(): string
    {
        return $this->writeAs($this->agentOn($this->codexAccount('Agent')));
    }

    /**
     * Adds the agent to the inbox and writes a message as that agent; gives back its id.
     */
    private function writeAs(AgentResource $writer): string
    {
        $this->dispatch(new AddInboxMemberCommand($this->inboxId, $writer->actorId()));

        return $this->asActor($writer, fn (): string => $this->inboxes()->send($this->inboxId, 'Which one?')->id);
    }

    /**
     * How many answers the agent owes.
     */
    private function owedCountOf(Actor $agent): int
    {
        return ActorFrame::query()
            ->forActor($agent->actorId())
            ->forTypes(['agents.reply_to_message', 'agents.reply_during_turn'])
            ->count();
    }

    /**
     * The inboxes domain.
     */
    private function inboxes(): InboxesApi
    {
        return $this->domain(InboxesApi::class);
    }
}
