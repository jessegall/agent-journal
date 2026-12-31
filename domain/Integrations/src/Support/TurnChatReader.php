<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use App\Engine\Actors\ActorUserReader;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Actors\UserActorType;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Contracts\DriverRunContract;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Contracts\UserChats;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Enums\InboxAccess;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Integrations\Dto\ContainerCaller;
use Domain\Integrations\Dto\TurnChats;
use Illuminate\Container\Attributes\Scoped;

/**
 * Finds the chats an agent works for right now: the one its turn began in, and those whose messages reached it since.
 */
#[Scoped]
final readonly class TurnChatReader
{
    public function __construct(
        private WorkingRunReader $runs,
        private UserChats $chats,
        private ChatOriginReader $origins,
        private AgentServiceLimitReader $limits,
        private InboxesApi $inboxes,
        private AgentsApi $agents,
        private ActorResolver $actors,
        private UserActorType $users,
        private ActorUserReader $actorUsers,
    ) {}

    /**
     * The chats of the turn the agent calls from, and otherwise of its last turn, such as for a change its user allowed
     * after it; none for an agent that never ran.
     */
    public function chatsOf(string $actorId): TurnChats
    {
        $run = $this->runs->callingRun()->filter(
            static fn (DriverRunContract $run): bool => $run->actorId === $actorId,
        );

        if ($run->isEmpty()) {
            $run = $this->runs->lastRunOf($actorId);
        }

        $chats = $run
            ->map(fn (DriverRunContract $run): TurnChats => $this->chatsAmong($actorId, $run->subjects()))
            ->getOrElse(new TurnChats([]));

        return $this->forActor($actorId, $chats);
    }

    /**
     * The chats that count for work in the chat alone.
     */
    public function chatsIn(string $chatId): TurnChats
    {
        return $this->chatsBehind([$chatId]);
    }

    /**
     * The chats that count for work an agent prepared in an inbox, such as a change its user allows later: those of
     * the inbox when a user is in it, else of the chat of a user that work began in; its turn's without an inbox.
     *
     * @param  string  $actorId
     * @param  Option<string>  $inboxId
     * @return TurnChats
     */
    public function chatsOfWork(string $actorId, Option $inboxId = new None()): TurnChats
    {
        return $inboxId
            ->map(fn (string $id): TurnChats => $this->forActor($actorId, $this->chats->shownFor($actorId, new Some($id))
                ->map($this->chatsIn(...))
                ->getOrCall(fn (): TurnChats => $this->chatsIn($id))))
            ->getOrCall(fn (): TurnChats => $this->chatsOf($actorId));
    }

    /**
     * The chats of the run or the process a request from a container comes from.
     */
    public function chatsOfCaller(ContainerCaller $caller): TurnChats
    {
        return $this->forActor($caller->actorId, $this->chatsAmong($caller->actorId, $caller->subjects));
    }

    /**
     * The chats as they count for the actor: without those with the agents below it, and narrowed by its lists.
     */
    private function forActor(string $actorId, TurnChats $chats): TurnChats
    {
        return $this->withoutChatsBelow($actorId, $chats)->narrowedTo($this->limits->limitOf($actorId));
    }

    /**
     * The chats, without the limiting ones between the actor and agents below it: those only count for approvals. That
     * holds while the actor takes part in the chat the work began in.
     */
    private function withoutChatsBelow(string $actorId, TurnChats $chats): TurnChats
    {
        if ($chats->offeringIds === [] || $chats->limitingIds === []) {
            return $chats;
        }

        $offering = $this->inboxes->findMany(InboxFilters::all()->only($chats->offeringIds)->withMembers());

        $isMember = $offering->every(
            static fn (InboxContract $chat): bool => in_array($actorId, $chat->memberActorIds(), true),
        );

        if (! $isMember) {
            return $chats;
        }

        $userIds = $offering->flatMap($this->orderingUserIdsOf(...))->unique()->values()->all();
        $limiting = $this->inboxes->findMany(InboxFilters::all()->only($chats->limitingIds)->withMembers());

        $memberIds = $limiting->flatMap(static fn (InboxContract $chat): array => $chat->memberActorIds())
            ->unique()
            ->values()
            ->all();

        $belowIds = $this->agents->findMany(AgentFilters::below($actorId)->amongActors($memberIds))
            ->map(static fn (AgentContract $agent): string => $agent->actorId)
            ->values()
            ->all();

        $belowChatIds = $limiting
            ->filter($this->isBelowChat(?, $actorId, $userIds, $belowIds))
            ->map(static fn (InboxContract $chat): string => $chat->id)
            ->values()
            ->all();

        $limitingIds = array_values(array_diff($chats->limitingIds, $belowChatIds));

        return new TurnChats($chats->offeringIds, $limitingIds, $chats->limit, $belowChatIds);
    }

    /**
     * The users of the chat who may write there, and so give orders.
     *
     * @param  InboxContract  $chat
     * @return list<string>
     */
    private function orderingUserIdsOf(InboxContract $chat): array
    {
        $userIds = array_filter($chat->memberActorIds(), $this->isUser(...));

        return array_values(array_filter(
            $userIds,
            static fn (string $userId): bool => $chat->memberAccessOf($userId)
                ->filter(static fn (InboxAccess $access): bool => $access === InboxAccess::Full)
                ->isDefined(),
        ));
    }

    /**
     * Whether the chat is one of the actor with agents below it: its users are exactly those given, no other ever left
     * it, only agents below take part beside them, and no user set anything there.
     *
     * @param  InboxContract  $chat
     * @param  string  $actorId
     * @param  list<string>  $userIds
     * @param  list<string>  $belowIds
     * @return bool
     */
    private function isBelowChat(InboxContract $chat, string $actorId, array $userIds, array $belowIds): bool
    {
        $members = $chat->memberActorIds();
        $users = array_values(array_filter($members, $this->isUser(...)));
        $others = array_diff($members, $users, [$actorId]);

        return $others !== []
            && array_diff($others, $belowIds) === []
            && array_diff($users, $userIds) === []
            && array_diff($userIds, $users) === []
            && array_diff($this->origins->leftUserIdsOf($chat->id), $userIds) === []
            && ! $this->origins->hasUserSetting($chat->id);
    }

    /**
     * Whether the actor is a user of the journal.
     */
    private function isUser(string $actorId): bool
    {
        return $this->users->includes($this->actors->actorOf($actorId));
    }

    /**
     * The chats of users behind the subjects, the first of which offers its accounts while each other one limits them.
     * Agents that work for no chat a user is in, such as a child agent whose message named none, count for the chat
     * their work began in. One that was taken out of the chat its turn began in gets nothing of it any more.
     *
     * @param  string  $actorId
     * @param  list<string>  $subjects
     * @return TurnChats
     */
    private function chatsAmong(string $actorId, array $subjects): TurnChats
    {
        $participants = [];
        $leftIds = [];
        $ownUserId = $this->actorUsers->userIdOf($actorId);

        foreach ($subjects as $subject) {
            foreach (InboxSubject::inboxIdOf($subject) as $inboxId) {
                $members = $this->origins->membersOf($inboxId);

                if ($this->chats->userIn($inboxId, new Some($members))->isDefined()) {
                    $participants[$inboxId] = $members;
                } elseif (array_diff($this->origins->leftUserIdsOf($inboxId), [$ownUserId]) !== []) {
                    $leftIds[] = $inboxId;
                }
            }
        }

        if ($participants === []) {
            $began = Option::fromValue($subjects[0] ?? null)->flatMap(InboxSubject::inboxIdOf(...));
            $workingIds = iterator_to_array($this->chats->shownFor($actorId, $began), preserve_keys: false);

            return $this->chatsBehind($workingIds)->limitedAlsoBy($leftIds);
        }

        $workingIds = array_keys($participants);
        $chats = $this->chatsBehind($workingIds, $workingIds)->limitedAlsoBy($leftIds);

        if (in_array($actorId, $participants[$workingIds[0]], true)) {
            return $chats;
        }

        return new TurnChats([], [...$chats->offeringIds, ...$chats->limitingIds]);
    }

    /**
     * The chats, and those the ones among them were made in that an agent made: the first offers its accounts.
     *
     * @param  list<string>  $workingIds
     * @param  list<string>  $withUsers
     * @return TurnChats
     */
    private function chatsBehind(array $workingIds, array $withUsers = []): TurnChats
    {
        $behind = array_map($this->origins->chatsBehind(...), $workingIds);
        $chatIds = array_values(array_unique(array_merge(...$behind)));
        $first = array_slice($chatIds, 0, 1);

        $offeringIds = array_values(array_filter(
            $first,
            fn (string $chatId): bool => in_array($chatId, $withUsers, true) || $this->origins->hasUser($chatId),
        ));

        return new TurnChats($offeringIds, array_values(array_diff($chatIds, $offeringIds)));
    }
}
