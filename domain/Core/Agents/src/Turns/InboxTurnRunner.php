<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Turns;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Bus\Exceptions\DomainRefusal;
use App\Engine\Drivers\Enums\StartStep;
use App\Engine\Drivers\Exceptions\StartNotReady;
use App\Engine\Drivers\PromptDelivery;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Projects\Contracts\WorkingFolderReader;
use App\Engine\Sessions\Contracts\SessionRunner;
use App\Engine\Sessions\Dto\TurnReply;
use App\Engine\Sessions\Exceptions\TurnBrokenOff;
use App\Engine\Sessions\MessageKeyFilter;
use App\Engine\Sessions\SessionSettings;
use Domain\Core\Agents\Commands\RecordTurnDelivery\RecordTurnDeliveryCommand;
use Domain\Core\Agents\Data\StartFailureData;
use Domain\Core\Agents\Dto\DeliveryObservation;
use Domain\Core\Agents\Enums\TurnDeliveryStatus;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Support\AgentAccountAccess;
use Domain\Core\Agents\Support\AgentStartsReader;
use Domain\Core\Agents\Support\ShownTextKeeper;
use Domain\Core\Agents\Support\UserChatReader;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\MessageContract;
use Domain\Core\Inboxes\MessageFilters;

/**
 * Runs an agent's turn in an inbox and writes the reply the turn ends with there.
 */
final readonly class InboxTurnRunner
{
    /**
     * How many of an inbox's newest messages are looked through for the agent's own answer.
     */
    private const int RECENT_MESSAGES = 20;

    public function __construct(
        private SessionRunner $sessions,
        private ActorResolver $actors,
        private WorkingFolderReader $folders,
        private InboxesApi $inboxes,
        private CommandBus $commands,
        private UserChatReader $userChats,
        private AgentAccountAccess $access,
        private StartRecorder $starts,
        private AgentStartsReader $startsReader,
        private ShownTextKeeper $texts,
    ) {}

    /**
     * How the agent runs its turn in the inbox: in the folder it works in, with that folder and its uploads mounted.
     *
     * @param  string  $actorId
     * @param  string  $inboxId
     * @return SessionSettings
     *
     * @throws DomainRefusal when the agent's folder cannot be used now or its start would cut off a running command
     */
    public function settingsOf(string $actorId, string $inboxId): SessionSettings
    {
        $agent = Agent::query()->forActorId($actorId)->firstOrFail();

        return $this->startableSettingsOf($agent, $inboxId);
    }

    /**
     * Writes why the turn cannot start or stopped as the agent's reply in the inbox.
     */
    public function refuse(string $actorId, string $inboxId, DomainRefusal $refusal): void
    {
        $this->starts->finish($actorId, $inboxId);

        $this->inboxes->send($inboxId, $refusal->getMessage());
    }

    /**
     * Notes that the turn starts once what the refusal is about is ready.
     */
    public function waitFor(string $actorId, string $inboxId, StartNotReady $refusal): void
    {
        $this->starts->waitFor($actorId, $inboxId, $refusal);
    }

    /**
     * Notes that the agent has nothing to start for in the inbox any more.
     */
    public function leaveStart(string $actorId, string $inboxId): void
    {
        $this->starts->finish($actorId, $inboxId);
    }

    /**
     * Whether the agent's start for the inbox failed and waits for Resume.
     */
    public function hasFailedStart(string $actorId, string $inboxId): bool
    {
        return $this->startsReader->hasFailed($actorId, $inboxId);
    }

    /**
     * Keeps the messages waiting for Resume, with why the turn could not start: a user sees it at the start in the chat,
     * an agent that wrote reads it as the reply.
     *
     * @param  string  $actorId
     * @param  string  $inboxId
     * @param  list<string>  $messageIds
     * @param  StartFailureData  $failure
     * @return void
     */
    public function keepWaiting(string $actorId, string $inboxId, array $messageIds, StartFailureData $failure): void
    {
        $reason = new Some($failure->reason);
        $observation = self::observationOf($inboxId, $messageIds, TurnDeliveryStatus::Waiting, $reason);

        $this->record($actorId, $inboxId, $observation);

        if ($this->userChats->isUserChat($inboxId)) {
            $this->starts->fail($actorId, $inboxId, $failure);

            return;
        }

        $this->starts->finish($actorId, $inboxId);

        $this->inboxes->send($inboxId, $failure->reason);
    }

    /**
     * Runs the turn on the prompt, which holds these messages, oldest first: the agent has read exactly those once its
     * driver takes the prompt, and its reply is to the newest of them, or for its user when that one answers the agent. A turn that ends without a reply, such as one that
     * failed, writes nothing; of one that broke off, what the user could read stays.
     *
     * @param  string  $actorId
     * @param  string  $inboxId
     * @param  SessionSettings  $settings
     * @param  string  $prompt
     * @param  array<string, int>  $versions  the version of each message the prompt holds, by its id; none for a turn
     *                                        about something else, whose reply is a message on its own
     */
    public function run(
        string $actorId,
        string $inboxId,
        SessionSettings $settings,
        string $prompt,
        array $versions,
    ): void {
        $actor = $this->actors->actorOf($actorId);
        $newestId = Option::fromValue(array_key_last($versions));
        $delivery = $this->deliveryOf($actorId, $inboxId, $versions);

        try {
            $reply = $this->sessions->request($actor, $settings, $prompt, $delivery);
        } catch (TurnBrokenOff $broken) {
            $this->texts->keep($broken->origin);

            throw $broken;
        }

        $this->starts->finish($actorId, $inboxId);

        foreach ($reply as $reply) {
            if ($this->isAfterAnswerOfAgent($inboxId, $newestId, $actor)) {
                foreach ($this->userChats->inboxAwaiting($actor) as $awaitingId) {
                    $answered = $newestId->filter(static fn (): bool => $awaitingId === $inboxId);

                    $this->inboxes->send($awaitingId, self::bodyOf($reply), $answered, $reply->origin);
                }

                return;
            }

            if ($this->hasAnswered($inboxId, $newestId, $actor)) {
                return;
            }

            $this->inboxes->send($inboxId, self::bodyOf($reply), $newestId, $reply->origin);
        }
    }

    /**
     * Whether the agent already answered the newest message itself during its turn, such as with the message tool, so
     * its closing words would be a second answer.
     *
     * @param  string  $inboxId
     * @param  Option<string>  $messageId
     * @param  Actor  $agent
     * @return bool
     */
    private function hasAnswered(string $inboxId, Option $messageId, Actor $agent): bool
    {
        foreach ($messageId as $answeredId) {
            $recent = $this->inboxes->findMessages(MessageFilters::inInbox($inboxId)->last(self::RECENT_MESSAGES));

            return $recent->contains(static fn (MessageContract $message): bool => $message->actorId === $agent->actorId()
                && $message->repliesToMessageId->getOrElse('') === $answeredId);
        }

        return false;
    }

    /**
     * Whether the turn was about another agent's answer to this one, whose writer does not wait for more.
     *
     * @param  string  $inboxId
     * @param  Option<string>  $messageId
     * @param  Actor  $agent
     * @return bool
     */
    private function isAfterAnswerOfAgent(string $inboxId, Option $messageId, Actor $agent): bool
    {
        return $messageId
            ->map(MessageFilters::inInbox($inboxId)->withQuoteAndFiles()->only(...))
            ->flatMap(fn (MessageFilters $filters): Option => Option::fromValue($this->inboxes->findMessages($filters)->first()))
            ->filter($this->userChats->isAnswerOfAgent(?, $agent))
            ->isDefined();
    }

    /**
     * The text of the reply, or a notice in its place when it holds a key.
     */
    private static function bodyOf(TurnReply $reply): string
    {
        if (! MessageKeyFilter::allows($reply->text)) {
            return __('agents.turns.inbox_turn_runner.reply_with_key');
        }

        return $reply->text;
    }

    /**
     * How the agent runs its turn in the inbox, with the steps its start takes recorded; refused when its folder cannot be
     * used now or its start would cut off a command that still runs.
     */
    private function startableSettingsOf(Agent $agent, string $inboxId): SessionSettings
    {
        $this->access->assertMayGoOn($agent);

        $folder = $this->folders->folderOf($agent);
        $settings = $agent->sessionSettingsFor($folder, $inboxId);

        $steps = $this->sessions->stepsOf($agent, $settings);

        $this->starts->begin($agent->actorId(), $inboxId, $steps);

        return $settings;
    }

    /**
     * The delivery of the messages: recorded as being handed over just before the driver may take them, and as taken,
     * with the agent recorded as their reader, once it did; refused, they wait for Resume. Of a turn about something else
     * only its start is followed.
     *
     * @param  string  $actorId
     * @param  string  $inboxId
     * @param  array<string, int>  $versions
     * @return PromptDelivery
     */
    private function deliveryOf(string $actorId, string $inboxId, array $versions): PromptDelivery
    {
        if ($versions === []) {
            return PromptDelivery::begunBy(fn () => $this->starts->reach($actorId, StartStep::ReadPrompt));
        }

        $messageIds = array_keys($versions);
        $sendingObservation = self::observationOf($inboxId, $messageIds, TurnDeliveryStatus::Sending);
        $acceptedObservation = self::observationOf($inboxId, $messageIds, TurnDeliveryStatus::Accepted);
        $failure = new StartFailureData(__('agents.turns.inbox_turn_runner.prompt_refused'));

        return new PromptDelivery(
            function () use ($actorId, $inboxId, $sendingObservation): void {
                $this->record($actorId, $inboxId, $sendingObservation);

                $this->starts->reach($actorId, StartStep::ReadPrompt);
            },
            fn () => $this->record($actorId, $inboxId, $acceptedObservation, $versions),
            fn () => $this->keepWaiting($actorId, $inboxId, $messageIds, $failure),
        );
    }

    /**
     * Records what the turn observed of the delivery.
     *
     * @param  string  $actorId
     * @param  string  $inboxId
     * @param  DeliveryObservation  $observation
     * @param  array<string, int>  $versions  the version of each message the driver took, by its id
     */
    private function record(
        string $actorId,
        string $inboxId,
        DeliveryObservation $observation,
        array $versions = [],
    ): void {
        $this->commands->dispatch(new RecordTurnDeliveryCommand($actorId, $inboxId, $observation, $versions));
    }

    /**
     * What the turn observed of the delivery of the messages.
     *
     * @param  string  $inboxId
     * @param  list<string>  $messageIds
     * @param  TurnDeliveryStatus  $status
     * @param  Option<string>  $reason  why the messages wait again
     * @return DeliveryObservation
     */
    private static function observationOf(
        string $inboxId,
        array $messageIds,
        TurnDeliveryStatus $status,
        Option $reason = new None(),
    ): DeliveryObservation {
        return new DeliveryObservation(self::causeKeyOf($inboxId, $messageIds), $messageIds, $status, $reason);
    }

    /**
     * The key of a batch of messages: the inbox and the newest message it holds.
     *
     * @param  string  $inboxId
     * @param  list<string>  $messageIds
     * @return string
     */
    private static function causeKeyOf(string $inboxId, array $messageIds): string
    {
        $newestId = (string) array_last($messageIds);

        return InboxSubject::of($inboxId).":{$newestId}";
    }
}
