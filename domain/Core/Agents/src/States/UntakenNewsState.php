<?php

declare(strict_types=1);

namespace Domain\Core\Agents\States;

use App\Engine\Drivers\HookCall;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Presence\Contracts\PresenceReader;
use App\Engine\Records\RecordReference;
use App\Engine\Sessions\Contracts\DriverRunContract;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\DriverRunFilters;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\ForActor;
use App\Engine\States\Attributes\Hook;
use App\Engine\States\Attributes\State;
use App\Engine\States\Concerns\HasNoToolRules;
use App\Engine\States\Contracts\ToolRuleSource;
use App\Engine\States\Enums\HookType;
use Carbon\CarbonImmutable;
use Domain\Core\Agents\AgentActorType;
use Domain\Core\Agents\Commands\NoteUntakenNews\NoteUntakenNewsCommand;
use Domain\Core\Agents\Dto\UntakenNews;
use Domain\Core\Agents\Events\AgentNewsLeftUntaken;
use Domain\Core\Agents\Events\AgentNewsTakenAgain;
use Domain\Core\Agents\Events\AgentNoticesShown;
use Domain\Core\Agents\Events\AgentNoticeWithdrawn;
use Domain\Core\Agents\Events\UntakenNewsDue;
use Domain\Core\Agents\Jobs\LookForUntakenNews;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\States\Concerns\ForgetsReadMessages;
use Domain\Core\Agents\Support\AgentHoldupReader;
use Domain\Core\Inboxes\Events\MessageDeleted;
use Domain\Core\Inboxes\Models\Message;
use Generator;
use Override;

/**
 * Keeps since when news waits for an agent, and has it shown once no turn took any of it for ten minutes. Its user is
 * notified then, and once more an hour later.
 */
#[State(AgentActorType::class, 'agents.untaken_news', uniqueBy: new Some([]))]
final class UntakenNewsState extends ActorState implements ToolRuleSource
{
    use ForgetsReadMessages;
    use HasNoToolRules;

    /**
     * How long news may wait while the agent could take it.
     */
    private const int WAIT_MINUTES = 10;

    /**
     * How long after the first notification the second one comes.
     */
    private const int SECOND_NOTICE_MINUTES = 60;

    /**
     * How often its user is notified at most.
     */
    private const int NOTICE_LIMIT = 2;

    /**
     * When each piece of news that waits was given, by its source.
     *
     * @var array<string, string>
     */
    public array $news = [];

    /**
     * The time of the next look; a look queued for another time is left out.
     *
     * @var Option<string>
     */
    public Option $lookAt;

    /**
     * Since when the agent is shown as taking no news; none while it is not.
     *
     * @var Option<string>
     */
    public Option $shownSince;

    /**
     * When its user was first notified; none while not.
     *
     * @var Option<string>
     */
    public Option $toldAt;

    /**
     * How often its user was notified.
     */
    public int $noticeCount = 0;

    public function __construct(
        private readonly PresenceReader $presence,
        private readonly DriverRunStore $runs,
        private readonly AgentHoldupReader $holdups,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function combine(ActorState $incoming): void
    {
        if ($incoming instanceof self) {
            $this->news += $incoming->news;
        }
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isFinished(): bool
    {
        return $this->news === [];
    }

    /**
     * What the agent is shown to take none of; none while it is not shown.
     *
     * @return Option<UntakenNews>
     */
    public function shown(): Option
    {
        return $this->shownSince->map(
            fn (string $since): UntakenNews => new UntakenNews(count($this->news), CarbonImmutable::parse($since)),
        );
    }

    // ----------[ Lifecycle ]----------

    /**
     * Queues the first look.
     *
     * @return Generator<mixed, LookForUntakenNews>
     */
    #[Override]
    public function onEnter(): Generator
    {
        yield $this->lookingAt(CarbonImmutable::now()->addMinutes(self::WAIT_MINUTES));
    }

    /**
     * Has the agent shown as usual again.
     *
     * @return Generator<mixed, NoteUntakenNewsCommand|AgentNewsTakenAgain>
     */
    #[Override]
    public function onExit(): Generator
    {
        yield from $this->hide();
    }

    // ----------[ Hooks ]----------

    /**
     * Lets go of the news, as a turn began.
     *
     * @param  HookCall  $call
     * @return list<never>
     */
    #[Hook(HookType::PromptSubmitted)]
    public function onPromptSubmitted(HookCall $call): array
    {
        return $this->takeAll();
    }

    /**
     * Lets go of the news, as the agent works.
     *
     * @param  HookCall  $call
     * @return list<never>
     */
    #[Hook(HookType::ToolRequested)]
    public function onToolRequested(HookCall $call): array
    {
        return $this->takeAll();
    }

    /**
     * Lets go of the news, as the agent works.
     *
     * @param  HookCall  $call
     * @return list<never>
     */
    #[Hook(HookType::ToolFinished)]
    public function onToolFinished(HookCall $call): array
    {
        return $this->takeAll();
    }

    // ----------[ Events ]----------

    /**
     * Shows the agent and has its user notified once its news waited too long, or looks again later.
     *
     * @param  UntakenNewsDue  $event
     * @return Generator<mixed, LookForUntakenNews|NoteUntakenNewsCommand|AgentNewsLeftUntaken|AgentNewsTakenAgain>
     */
    #[ForActor('actorId')]
    public function onUntakenNewsDue(UntakenNewsDue $event): Generator
    {
        $now = CarbonImmutable::now();

        // A queue that runs work at once looks too early, and another look was queued since a stale one.
        if ($event->actorId !== $this->actorId || ! $this->isLookAt($event->dueAt) || $now->isBefore($event->dueAt)) {
            return;
        }

        // Each queued look counts once.
        $this->lookAt = new None();

        if ($this->isExcused()) {
            yield from $this->hide();

            $this->news = array_fill_keys(array_keys($this->news), $now->toIso8601String());

            yield $this->lookingAt($now->addMinutes(self::WAIT_MINUTES));

            return;
        }

        $since = $this->oldest();
        $dueAt = $since->addMinutes(self::WAIT_MINUTES);

        if ($now->isBefore($dueAt)) {
            yield $this->lookingAt($dueAt);

            return;
        }

        yield from $this->show($since, $now);
    }

    /**
     * Lets go of the news the agent was shown.
     *
     * @param  AgentNoticesShown  $event
     * @return list<never>
     */
    #[ForActor('actorId')]
    public function onAgentNoticesShown(AgentNoticesShown $event): array
    {
        if ($event->actorId === $this->actorId) {
            array_map($this->forget(...), $event->sources);
        }

        return [];
    }

    /**
     * Lets go of the news that was taken back.
     *
     * @param  AgentNoticeWithdrawn  $event
     * @return list<never>
     */
    #[ForActor('actorId')]
    public function onAgentNoticeWithdrawn(AgentNoticeWithdrawn $event): array
    {
        if ($event->actorId === $this->actorId) {
            array_map($this->forget(...), $event->sources);
        }

        return [];
    }

    /**
     * Lets go of a message that was deleted.
     *
     * @param  MessageDeleted  $event
     * @return list<never>
     */
    #[ForActor('memberActorIds')]
    public function onMessageDeleted(MessageDeleted $event): array
    {
        $this->forgetMessage($event->messageId);

        return [];
    }

    // ----------[ Internals ]----------

    /**
     * Shows the agent as taking no news, and has its user notified when a notification is due.
     *
     * @param  CarbonImmutable  $since
     * @param  CarbonImmutable  $now
     * @return Generator<mixed, LookForUntakenNews|NoteUntakenNewsCommand|AgentNewsLeftUntaken>
     */
    private function show(CarbonImmutable $since, CarbonImmutable $now): Generator
    {
        $isToldToOwner = $this->isToldToOwner($now);

        $this->shownSince = new Some($since->toIso8601String());

        if ($isToldToOwner) {
            $this->noticeCount++;
            $this->toldAt = $this->toldAt->orElse(new Some($now->toIso8601String()));
        }

        yield new NoteUntakenNewsCommand($this->actorId, true);

        foreach (Agent::query()->forActorId($this->actorId)->option() as $agent) {
            yield new AgentNewsLeftUntaken(
                $agent->id,
                $this->actorId,
                $agent->number,
                $agent->name,
                count($this->news),
                $since,
                $isToldToOwner,
                $agent->owner_actor_id,
            );
        }

        if ($this->noticeCount < self::NOTICE_LIMIT) {
            $told = CarbonImmutable::parse($this->toldAt->getOrElse($now->toIso8601String()));

            yield $this->lookingAt($told->addMinutes(self::SECOND_NOTICE_MINUTES));
        }
    }

    /**
     * Whether its user is to be notified now: at first, and once more when enough time passed.
     */
    private function isToldToOwner(CarbonImmutable $now): bool
    {
        $secondAt = $this->toldAt
            ->map(static fn (string $told): CarbonImmutable => CarbonImmutable::parse($told))
            ->map(static fn (CarbonImmutable $told): CarbonImmutable => $told->addMinutes(self::SECOND_NOTICE_MINUTES));

        return $this->noticeCount < self::NOTICE_LIMIT && $secondAt->filter($now->isBefore(...))->isEmpty();
    }

    /**
     * Stops showing the agent, when it is shown.
     *
     * @return Generator<mixed, NoteUntakenNewsCommand|AgentNewsTakenAgain>
     */
    private function hide(): Generator
    {
        if ($this->shownSince->isEmpty()) {
            return;
        }

        $this->shownSince = new None();

        yield new NoteUntakenNewsCommand($this->actorId, false);

        foreach (Agent::query()->forActorId($this->actorId)->option() as $agent) {
            yield new AgentNewsTakenAgain($agent->id, $this->actorId, $agent->number, $agent->owner_actor_id);
        }
    }

    /**
     * The job that looks at this time, which replaces any look queued before.
     */
    private function lookingAt(CarbonImmutable $moment): LookForUntakenNews
    {
        // A queue keeps whole seconds, so a look in a part of one would come before its time.
        $moment = $moment->startOfSecond()->addSecond();

        $this->lookAt = new Some($moment->toIso8601String());

        return new LookForUntakenNews($this->actorId, $moment)->delay($moment);
    }

    /**
     * Whether the look queued for this time is the one awaited.
     */
    private function isLookAt(CarbonImmutable $moment): bool
    {
        return $this->lookAt->select($moment->toIso8601String())->isDefined();
    }

    /**
     * When the news that waits longest was given.
     */
    private function oldest(): CarbonImmutable
    {
        $moments = $this->news;

        sort($moments);

        return CarbonImmutable::parse($moments[0]);
    }

    /**
     * Whether something else already says why the agent takes no news: it is not connected, a turn runs, a user stopped
     * it, it waits for a process or an answer, or its account is used up.
     */
    private function isExcused(): bool
    {
        if (! $this->presence->isOnline($this->actorId)) {
            return true;
        }

        $newest = $this->runs->findFirst(DriverRunFilters::byActors($this->actorId)->withActivity());

        if ($newest->filter(self::isHeldByRun(...))->isDefined()) {
            return true;
        }

        if ($this->holdups->waitingAmong([$this->actorId]) !== []) {
            return true;
        }

        return Agent::query()->forActorId($this->actorId)->option()
            ->filter(fn (Agent $agent): bool => $this->holdups->usedUpAccountsAmong([$agent->account_id]) !== [])
            ->isDefined();
    }

    /**
     * Whether a user stopped the run, or it works on a turn.
     */
    private static function isHeldByRun(DriverRunContract $run): bool
    {
        return $run->isStopRequested || $run->isWorkingOnTurn();
    }

    /**
     * Lets go of all the news.
     *
     * @return list<never>
     */
    private function takeAll(): array
    {
        $this->news = [];

        return [];
    }

    /**
     * Lets go of the news of the source.
     */
    private function forget(string $source): void
    {
        unset($this->news[$source]);
    }

    /**
     * Lets go of the news of a message that was read or deleted.
     */
    private function forgetMessage(string $messageId): void
    {
        $this->forget(RecordReference::to(Message::class, $messageId)->toText());
    }
}
