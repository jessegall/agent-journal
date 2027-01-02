<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Turns;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Bus\Exceptions\DomainRefusal;
use App\Engine\Drivers\Accounts\Contracts\AccountsApi;
use App\Engine\Drivers\Accounts\Exceptions\AccountRefused;
use App\Engine\Drivers\Accounts\UsageLimitWords;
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
use App\Engine\Sessions\Exceptions\TurnFailed;
use App\Engine\Sessions\MessageKeyFilter;
use App\Engine\Sessions\SessionSettings;
use Carbon\CarbonImmutable;
use Domain\Core\Agents\Commands\RecordTurnDelivery\RecordTurnDeliveryCommand;
use Domain\Core\Agents\Commands\RecordUsedChoice\RecordUsedChoiceCommand;
use Domain\Core\Agents\Commands\StartAgent\StartAgentCommand;
use Domain\Core\Agents\Contracts\AssignmentWait;
use Domain\Core\Agents\Data\ResumeAgentData;
use Domain\Core\Agents\Data\StartFailureData;
use Domain\Core\Agents\Data\UsedChoiceData;
use Domain\Core\Agents\Dto\DeliveryObservation;
use Domain\Core\Agents\Dto\OnServer;
use Domain\Core\Agents\Dto\TurnInInbox;
use Domain\Core\Agents\Enums\TurnDeliveryStatus;
use Domain\Core\Agents\Exceptions\AgentGone;
use Domain\Core\Agents\Exceptions\AgentRefused;
use Domain\Core\Agents\Exceptions\NoProviderAnswers;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Jobs\AnnounceHeldRestart;
use Domain\Core\Agents\Jobs\ResumeCutOffTurn;
use Domain\Core\Agents\Jobs\TryTurnAgain;
use Domain\Core\Agents\Messages\AssignmentAnswer;
use Domain\Core\Agents\Messages\AssignmentReader;
use Domain\Core\Agents\Messages\ReplyTriggerResolver;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Models\TurnDelivery;
use Domain\Core\Agents\Support\AgentStartsReader;
use Domain\Core\Agents\Support\ContextSizeReader;
use Domain\Core\Agents\Support\HeldBackMessages;
use Domain\Core\Agents\Support\OutsiderReader;
use Domain\Core\Agents\Support\OwnerInboxReader;
use Domain\Core\Agents\Support\ShownTextKeeper;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\TurnMessagesReader;
use Domain\Core\Inboxes\Dto\MessageCopy;
use Domain\Core\Inboxes\Enums\MessageGuarding;
use Domain\Core\Inboxes\MessageFilters;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Contracts\Bus\Dispatcher;

/**
 * Runs an agent's turn in an inbox and writes the reply the turn ends with there.
 */
#[Scoped]
final readonly class InboxTurnRunner
{
    /**
     * How soon a turn goes on after it broke off in the middle, in seconds.
     */
    private const int RESUME_SECONDS = 5;

    public function __construct(
        private SessionRunner $sessions,
        private ActorResolver $actors,
        private WorkingFolderReader $folders,
        private InboxesApi $inboxes,
        private CommandBus $commands,
        private OwnerInboxReader $ownerInboxes,
        private CurrentActor $current,
        private StartRecorder $starts,
        private AgentStartsReader $startsReader,
        private ShownTextKeeper $texts,
        private AssignmentReader $assignments,
        private AssignmentWait $waits,
        private AssignmentAnswer $answered,
        private OutsiderReader $outsiders,
        private ContextSizeReader $sizes,
        private TurnWork $work,
        private GitServerReader $gitServers,
        private UsedUpAccountSwitcher $switcher,
        private MissingImageReader $images,
        private PatientTurnRunner $patient,
        private Dispatcher $jobs,
        private ReplyTriggerResolver $triggers,
        private TurnMessagesReader $turnMessages,
        private AccountsApi $accounts,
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
     * Has the agent's folder that could not be made, made once more, so a turn waits for it instead of giving up.
     */
    public function prepareAgain(string $actorId): void
    {
        $this->folders->prepareAgain($this->actors->actorOf($actorId));
    }

    /**
     * Writes why the turn cannot start or stopped as the agent's reply in the inbox.
     */
    public function refuse(string $actorId, string $inboxId, DomainRefusal $refusal): void
    {
        $this->starts->finishNews($actorId, $inboxId);

        $this->writeNotice($inboxId, $refusal->getMessage());
    }

    /**
     * Notes that the turn starts once what the refusal is about is ready. While its folder is made, its image is looked at
     * too, so both are made at the same time.
     */
    public function waitFor(string $actorId, string $inboxId, StartNotReady $refusal): void
    {
        $isAboutImage = $refusal->step()->is(StartStep::BuildImage);
        $beside = $isAboutImage ? [] : $this->images->stepsOf($actorId);

        $this->starts->waitFor($actorId, $inboxId, $refusal, $beside);
    }

    /**
     * How long the start of the agent waits at the step by now; none while it is not there.
     *
     * @param  string  $actorId
     * @param  string  $inboxId
     * @param  StartStep  $step
     * @return Option<int>
     */
    public function secondsWaited(string $actorId, string $inboxId, StartStep $step): Option
    {
        return $this->starts->secondsWaited($actorId, $inboxId, $step);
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
     * an agent that wrote reads it as the reply, once for as long as the reason stays the same.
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
        $isKnown = self::isKnownReason($actorId, $inboxId, $messageIds, $failure);

        $this->record($actorId, $inboxId, $observation);

        // A start that waits for processes stands in every chat, as that is where they are stopped.
        if ($failure->isHeldByProcesses()) {
            $this->keepHeld($actorId, $inboxId, $failure, $isKnown);

            return;
        }

        if ($this->ownerInboxes->isOwnerIn($inboxId, $actorId)) {
            $this->starts->fail($actorId, $inboxId, $failure);

            return;
        }

        // The writer read this reason already and gets no second notice, so the start says that the reply failed.
        if ($isKnown) {
            $this->starts->fail($actorId, $inboxId, $failure);

            return;
        }

        $this->tellWhy($actorId, $inboxId, $failure);
    }

    /**
     * Shows the start that waits for processes, and has the agent above told when it still waits later.
     */
    private function keepHeld(string $actorId, string $inboxId, StartFailureData $failure, bool $isKnown): void
    {
        $this->starts->fail($actorId, $inboxId, $failure);

        if ($isKnown) {
            return;
        }

        $announcement = new AnnounceHeldRestart($actorId, $inboxId)->delay(AnnounceHeldRestart::SECONDS_AFTER);

        $this->jobs->dispatch($announcement);

        if (! $this->ownerInboxes->isOwnerIn($inboxId, $actorId)) {
            $this->writeNotice($inboxId, $failure->reason);
        }
    }

    /**
     * Runs the turn on the prompt, which holds these messages, oldest first. The agent has read them once its driver
     * takes the prompt, and its reply is to the newest of them; a turn that ends without a reply writes nothing.
     *
     * @param  string  $actorId
     * @param  string  $inboxId
     * @param  SessionSettings  $settings
     * @param  string  $prompt
     * @param  array<string, int>  $versions  the version of each message the prompt holds, by its id; none for a turn
     *                                        about something else, whose reply is a message on its own
     * @param  bool  $goesOn  whether it goes on with the turn before, as one does that no user typed a message of
     * @param  bool  $isAgain  whether no provider answered the turn before
     */
    public function run(
        string $actorId,
        string $inboxId,
        SessionSettings $settings,
        string $prompt,
        array $versions,
        bool $goesOn = false,
        bool $isAgain = false,
    ): void {
        $actor = $this->actors->actorOf($actorId);
        $newestId = Option::fromValue(array_key_last($versions));
        $delivery = $this->deliveryOf($actorId, $inboxId, $settings, $versions);
        $repeated = $this->deliveryOf($actorId, $inboxId, $settings, []);
        $turn = new TurnInInbox($actorId, $inboxId, $prompt, array_keys($versions), $isAgain);
        $beganAt = CarbonImmutable::now();

        try {
            $continues = $goesOn || ! $this->triggers->isAnyTypedByWriterOf(array_keys($versions), $inboxId);

            $counted = $settings->countingFor(
                $this->work->addedFor($actorId, $inboxId, array_keys($versions), $continues),
            );

            $reaching = $counted->reaching($this->gitServers->serversFor($actorId, $counted));
            $reply = $this->patient->request($actor, $turn, $reaching, $delivery, $repeated);
        } catch (AgentGone) {
            return;
        } catch (NoProviderAnswers) {
            $isForPerson = $this->triggers->isAnyFromUser($turn->messageIds);
            $again = new TryTurnAgain($turn)->startingFirstWhen($isForPerson);

            $this->jobs->dispatch($again->delay(TryTurnAgain::SECONDS_BETWEEN));

            return;
        } catch (TurnBrokenOff $broken) {
            report($broken);

            $this->texts->keep($broken->origin);

            $this->starts->finish($actorId, $inboxId);

            // A busy provider answers again within seconds, and a program that was killed starts again as soon.
            $this->jobs->dispatch(new ResumeCutOffTurn($broken->origin->runId)->delay(self::RESUME_SECONDS));

            return;
        } catch (TurnFailed $failed) {
            report($failed);

            $this->texts->keep($failed->origin);

            foreach ($failed->refusedAccountId as $accountId) {
                $this->showRefused($turn, $accountId);

                return;
            }

            $this->showFailed($actorId, $inboxId, array_keys($versions), StartFailureData::ofTurn($failed));

            return;
        }

        $this->starts->finish($actorId, $inboxId);

        $isWaiting = false;

        if ($this->assignments->activeWorkOf($inboxId, $actorId)->isDefined()) {
            $newestId = $this->answered->answeredBy($inboxId, $actorId);
            $isWaiting = $this->waits->keepsWordsBack($inboxId, $actorId);
        }

        foreach ($reply as $whole) {
            if ($this->texts->hasKept($inboxId, $whole)) {
                return;
            }

            $reply = $whole->withoutNothingNew();

            // What a child agent says while it waits is no report, so without a reply command it is narration.
            if ($isWaiting && ! $this->texts->isAddressed($reply)) {
                $this->keepNarration($inboxId, $reply);

                $this->texts->withdraw($reply->origin);

                return;
            }

            $origin = new Some($reply->origin);
            $turnIds = $goesOn ? [] : $this->takenWith($actorId, $inboxId, $versions);
            $isAfterAnswer = $this->isAfterAnswerOfAgent($inboxId, $newestId, $actor);

            if ($reply->hasNothingNew()) {
                $this->texts->withdraw($reply->origin);

                return;
            }

            if ($isAfterAnswer) {
                foreach ($this->ownerInboxes->inboxAwaiting($actor) as $awaitingId) {
                    $answered = $awaitingId === $inboxId ? $newestId : new None();

                    foreach ($this->wordsFor($awaitingId, $reply) as $words) {
                        $copy = new Some(MessageCopy::placedAt()->ofTurn($turnIds));

                        $send = $this->inboxes->send($awaitingId, self::bodyOf($words), $answered, $origin, $copy, ...);

                        HeldBackMessages::unlessHeldBack($send);
                    }
                }

                return;
            }

            if (! $this->hasMoreToSay($whole, $reply) && $this->hasAnswered($inboxId, $actor, $beganAt, $newestId)) {
                $this->texts->withdraw($reply->origin);

                return;
            }

            foreach ($this->replyIn($inboxId, $reply) as $words) {
                $writtenAt = $this->texts->writtenAtOf($reply);
                $copy = new Some(MessageCopy::placedAt($writtenAt)->ofTurn($turnIds));

                $send = $this->inboxes->send($inboxId, self::bodyOf($words), $newestId, $origin, $copy, ...);

                if (HeldBackMessages::unlessHeldBack($send)->isEmpty()) {
                    $this->texts->withdraw($reply->origin);
                }

                return;
            }

            $this->texts->withdraw($reply->origin);
        }
    }

    /**
     * Every message the turn took: those its prompt held, and those that came while it ran; none when that cannot be
     * told.
     *
     * @param  string  $actorId
     * @param  string  $inboxId
     * @param  array<string, int>  $versions  the version of each message the prompt holds, by its id
     * @return list<string>
     */
    private function takenWith(string $actorId, string $inboxId, array $versions): array
    {
        return $this->turnMessages->takenBy($inboxId, $actorId)
            ->map(static fn (array $taken): array => array_values(array_unique([...array_keys($versions), ...$taken])))
            ->getOrElse([]);
    }

    /**
     * Whether the turn closed with words of its own, or its reply names who it is for.
     */
    private function hasMoreToSay(TurnReply $whole, TurnReply $reply): bool
    {
        return $whole->hasClosingWords() || $this->texts->isAddressed($reply);
    }

    /**
     * Writes what the reply says as narration, unless someone of another journal reads along or it says nothing.
     */
    private function keepNarration(string $inboxId, TurnReply $reply): void
    {
        if ($reply->hasNothingNew() || $this->outsiders->isIn($inboxId)) {
            return;
        }

        $words = $this->texts->keepLines($inboxId, $reply);
        $copy = new Some(MessageCopy::narration($this->texts->writtenAtOf($reply)));

        HeldBackMessages::unlessHeldBack($this->inboxes->send($inboxId, self::bodyOf($words), copy: $copy, ...));
    }

    /**
     * Writes what the journal has to say in the agent's name, which no guard judges.
     */
    private function writeNotice(string $inboxId, string $notice): void
    {
        $this->inboxes->send($inboxId, $notice, guarding: new Some(MessageGuarding::JournalWords));
    }

    /**
     * Shows why the turn failed: its messages wait for Resume, and one about something else says it in the inbox.
     *
     * @param  string  $actorId
     * @param  string  $inboxId
     * @param  list<string>  $messageIds
     * @param  StartFailureData  $failure
     * @return void
     */
    private function showFailed(string $actorId, string $inboxId, array $messageIds, StartFailureData $failure): void
    {
        if ($messageIds !== []) {
            $this->keepWaiting($actorId, $inboxId, $messageIds, $failure);

            return;
        }

        $this->tellWhy($actorId, $inboxId, $failure);
    }

    /**
     * Writes why the turn failed in the inbox. What a provider says of a used up account stands at the start, where only
     * users see it, and an agent that wrote reads what to do next.
     */
    private function tellWhy(string $actorId, string $inboxId, StartFailureData $failure): void
    {
        if (! UsageLimitWords::areIn($failure->reason)) {
            $this->starts->finish($actorId, $inboxId);

            $this->writeNotice($inboxId, $failure->reason);

            return;
        }

        $this->starts->fail($actorId, $inboxId, $failure);

        if (! $this->ownerInboxes->isOwnerIn($inboxId, $actorId)) {
            $this->writeNotice($inboxId, __('agents.starts.failure.provider_stopped'));
        }
    }

    /**
     * Says that the sign-in was refused. An agent that moved to another account runs the turn there, and one that did not
     * keeps its messages waiting.
     */
    private function showRefused(TurnInInbox $turn, string $accountId): void
    {
        foreach ($this->accounts->findById($accountId) as $account) {
            $refusal = AccountRefused::signInRefused($account->provider->label(), $account->label);
            $failure = StartFailureData::ofRefusal($refusal);

            if (Agent::query()->forActorId($turn->actorId)->onAccount($accountId)->exists()) {
                $this->showFailed($turn->actorId, $turn->inboxId, $turn->messageIds, $failure);

                return;
            }

            $this->starts->finish($turn->actorId, $turn->inboxId);

            $this->writeNotice($turn->inboxId, $failure->reason);

            $again = new TryTurnAgain($turn)->startingFirstWhen($this->triggers->isAnyFromUser($turn->messageIds));

            $this->jobs->dispatch($again);
        }
    }

    /**
     * Whether one of the messages waits for the same reason already, so the inbox holds it.
     *
     * @param  string  $actorId
     * @param  string  $inboxId
     * @param  list<string>  $messageIds
     * @param  StartFailureData  $failure
     * @return bool
     */
    private static function isKnownReason(
        string $actorId,
        string $inboxId,
        array $messageIds,
        StartFailureData $failure,
    ): bool {
        return TurnDelivery::query()
            ->forActorId($actorId)
            ->inInbox($inboxId)
            ->forReason($failure->reason)
            ->containingAny($messageIds)
            ->exists();
    }

    /**
     * Whether the agent already answered the newest message itself during its turn, such as with the message tool.
     *
     * @param  string  $inboxId
     * @param  Actor  $agent
     * @param  CarbonImmutable  $beganAt  when the turn began; an answer of an earlier turn is not its report
     * @param  Option<string>  $messageId
     * @return bool
     */
    private function hasAnswered(
        string $inboxId,
        Actor $agent,
        CarbonImmutable $beganAt,
        Option $messageId = new None(),
    ): bool {
        $since = $beganAt->subMicrosecond();

        foreach ($messageId as $answeredId) {
            return $this->inboxes->messageExists(
                MessageFilters::inInbox($inboxId)->answering($answeredId)->writtenBy($agent)->since($since),
            );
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
            ->flatMap(fn (MessageFilters $filters): Option => Option::fromValue(
                $this->inboxes->findMessages($filters)->first(),
            ))
            ->filter($this->ownerInboxes->isAnswerOfAgent(?, $agent))
            ->isDefined();
    }

    /**
     * What of the reply goes in the inbox: all of it, or only its closing words where someone of another journal reads
     * along, as the rest is about how the agent worked.
     *
     * @param  string  $inboxId
     * @param  TurnReply  $reply
     * @return Option<string>
     */
    private function wordsFor(string $inboxId, TurnReply $reply): Option
    {
        if ($this->outsiders->isIn($inboxId)) {
            return $reply->closingWords;
        }

        return new Some($reply->text());
    }

    /**
     * What the agent answers with in the inbox it works in, once what it wrote on the way stands there before it.
     *
     * @param  string  $inboxId
     * @param  TurnReply  $reply
     * @return Option<string>
     */
    private function replyIn(string $inboxId, TurnReply $reply): Option
    {
        if ($this->outsiders->isIn($inboxId)) {
            return $reply->closingWords;
        }

        return new Some($this->texts->keepLines($inboxId, $reply));
    }

    /**
     * The text of the reply, or a notice in its place when it holds a key.
     */
    private static function bodyOf(string $text): string
    {
        if (! MessageKeyFilter::allows($text)) {
            return __('agents.turns.inbox_turn_runner.reply_with_key');
        }

        return $text;
    }

    /**
     * How the agent runs its turn in the inbox, with the steps its start takes recorded; refused when its folder cannot be
     * used now or its start would cut off a command that still runs.
     */
    private function startableSettingsOf(Agent $agent, string $inboxId): SessionSettings
    {
        $this->switcher->switchWhenUsedUp($agent->id);

        $agent->refresh();

        $this->assertMayRunTurn($agent, $inboxId);

        // The turn runs on the choices that were checked, also when they changed since the agent was read.
        $agent->refresh();

        $folder = $this->folders->folderOf($agent);
        $settings = $agent->sessionSettingsFor($folder, $inboxId, $this->sizes->of($agent)->tokens);

        $steps = $this->sessions->stepsOf($agent, $settings);

        $this->starts->begin($agent->actorId(), $inboxId, $steps);

        return $settings;
    }

    /**
     * Refuses the turn unless the agent may start on the server now.
     */
    private function assertMayRunTurn(Agent $agent, string $inboxId): void
    {
        $command = new StartAgentCommand(new OnServer(), ResumeAgentData::new($agent->id, $inboxId));
        $started = $this->current->actingAs($agent->actorId(), $this->commands->dispatch($command, ...));

        if (! $started->mayRunTurn) {
            throw AgentRefused::startChanged();
        }
    }

    /**
     * The delivery of the messages: recorded as being handed over just before the driver may take them, and as taken,
     * with the agent recorded as their reader, once it did; refused, they wait for Resume. Of a turn about something else
     * only its start is followed.
     *
     * @param  string  $actorId
     * @param  string  $inboxId
     * @param  SessionSettings  $settings
     * @param  array<string, int>  $versions
     * @return PromptDelivery
     */
    private function deliveryOf(
        string $actorId,
        string $inboxId,
        SessionSettings $settings,
        array $versions,
    ): PromptDelivery {
        if ($versions === []) {
            return PromptDelivery::begunBy(function () use ($actorId, $inboxId, $settings): void {
                self::assertStillThere($actorId);

                $this->recordChoice($actorId, $inboxId, $settings);

                $this->starts->reach($actorId, StartStep::ReadPrompt);

                $this->starts->assertNotEnded($actorId, $inboxId);
            });
        }

        $messageIds = array_keys($versions);
        $sendingObservation = self::observationOf($inboxId, $messageIds, TurnDeliveryStatus::Sending);
        $acceptedObservation = self::observationOf($inboxId, $messageIds, TurnDeliveryStatus::Accepted);
        $failure = StartFailureData::from(['reason' => __('agents.turns.inbox_turn_runner.prompt_refused')]);

        return new PromptDelivery(
            function () use ($actorId, $inboxId, $sendingObservation): void {
                self::assertStillThere($actorId);

                $this->record($actorId, $inboxId, $sendingObservation);

                $this->starts->reach($actorId, StartStep::ReadPrompt);

                $this->starts->assertNotEnded($actorId, $inboxId);
            },
            function () use ($actorId, $inboxId, $settings, $acceptedObservation, $versions, $messageIds): void {
                $this->record($actorId, $inboxId, $acceptedObservation, $versions);

                $this->recordChoice($actorId, $inboxId, $settings, new Some($messageIds[0]));
            },
            fn () => $this->keepWaiting($actorId, $inboxId, $messageIds, $failure),
        );
    }

    /**
     * Ends the turn of an agent that was deleted while its driver started.
     *
     * @param  string  $actorId
     *
     * @throws AgentGone
     */
    private static function assertStillThere(string $actorId): void
    {
        if (Agent::query()->forActorId($actorId)->doesntExist()) {
            throw AgentGone::deleted($actorId);
        }
    }

    /**
     * Records what the turn runs on, for an agent that is still there.
     *
     * @param  string  $actorId
     * @param  string  $inboxId
     * @param  SessionSettings  $settings
     * @param  Option<string>  $firstMessageId  the first message the turn is about; none for one about something else
     */
    private function recordChoice(
        string $actorId,
        string $inboxId,
        SessionSettings $settings,
        Option $firstMessageId = new None(),
    ): void {
        $choice = UsedChoiceData::ofSettings($settings);

        foreach (Agent::query()->forActorId($actorId)->option() as $agent) {
            $this->commands->dispatch(new RecordUsedChoiceCommand($agent->id, $choice, $inboxId, $firstMessageId));
        }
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
