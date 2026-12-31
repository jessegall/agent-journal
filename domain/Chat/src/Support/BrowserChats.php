<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Carbon\CarbonImmutable;
use Closure;
use Domain\Chat\Data\BrowserChatsData;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Enums\ArchiveFilter;
use Domain\Core\Inboxes\InboxFilters;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Collection;

/**
 * The chats an actor has open in the browser of the request, which stay as they are while it opens and closes others in
 * another browser. One that opened none yet has those the actor has open anywhere.
 */
#[Scoped]
final readonly class BrowserChats
{
    /**
     * The most chats a browser begins with or shows by itself: those never opened, then those opened last. One it keeps
     * open stays beside them.
     */
    public const int SHOWN_LIMIT = 100;

    public function __construct(private Session $session, private InboxesApi $inboxes) {}

    /**
     * The chats open in the browser, those the actor joined since first and then the one opened last.
     *
     * @param  Actor  $actor
     * @param  Closure(InboxFilters): InboxFilters  $withFacts  what is read of each, always with its members
     * @return Collection<int, InboxContract>
     */
    public function openOf(Actor $actor, Closure $withFacts): Collection
    {
        $shown = $this->inboxes->findMany($withFacts(self::firstShownTo($actor)));

        return BrowserChatsData::fromSession($this->session, $actor->actorId())
            ->map($this->openAmong($shown, ?, $actor, $withFacts))
            ->getOrElse($shown->values());
    }

    /**
     * The chat opened last in the browser; none when it has none open.
     *
     * @param  Actor  $actor
     * @return Option<InboxContract>
     */
    public function lastOpenedOf(Actor $actor): Option
    {
        $openIds = BrowserChatsData::fromSession($this->session, $actor->actorId())
            ->map(static fn (BrowserChatsData $kept): array => $kept->openIds);

        return $openIds
            ->map($this->firstActiveOf(?, $actor))
            ->getOrCall(fn (): Option => $this->inboxes->findFirst(InboxFilters::shownTo($actor)));
    }

    /**
     * Notes that the actor opened the chat in the browser.
     */
    public function open(Actor $actor, string $chatId): void
    {
        $this->chatsOf($actor)->withOpened($chatId)->keepIn($this->session);
    }

    /**
     * Notes that the actor closed the chats in the browser.
     */
    public function close(Actor $actor, string ...$chatIds): void
    {
        $this->chatsOf($actor)->withClosed(...$chatIds)->keepIn($this->session);
    }

    /**
     * What the browser keeps, or what it begins with: the chats the actor has open anywhere.
     */
    private function chatsOf(Actor $actor): BrowserChatsData
    {
        return BrowserChatsData::fromSession($this->session, $actor->actorId())->getOrCall(
            fn (): BrowserChatsData => BrowserChatsData::from([
                'actorId' => $actor->actorId(),
                'since' => CarbonImmutable::now(),
                'openIds' => $this->inboxes->findMany(self::firstShownTo($actor))->pluck('id')->values()->all(),
            ]),
        );
    }

    /**
     * The first of the chats the actor has open anywhere: those never opened, then those opened last.
     */
    private static function firstShownTo(Actor $actor): InboxFilters
    {
        return InboxFilters::shownTo($actor)->limit(self::SHOWN_LIMIT);
    }

    /**
     * The chats the browser has open: of those open anywhere the ones it keeps, and the others it keeps, such as one that
     * was closed elsewhere.
     *
     * @param  Collection<string, covariant InboxContract>  $shown
     * @param  BrowserChatsData  $kept
     * @param  Actor  $actor
     * @param  Closure(InboxFilters): InboxFilters  $withFacts
     * @return Collection<int, InboxContract>
     */
    private function openAmong(Collection $shown, BrowserChatsData $kept, Actor $actor, Closure $withFacts): Collection
    {
        $open = $shown->filter(
            static fn (InboxContract $chat): bool => $kept->hasOpen($chat->id, $chat->joinedAtOf($actor->actorId())),
        );

        $others = array_values(array_diff($kept->openIds, $shown->pluck('id')->all()));

        if ($others !== []) {
            $filters = InboxFilters::forActor($actor)->listed()->matching(ArchiveFilter::Active)->only($others);

            $open = $open->concat($this->inboxes->findMany($withFacts($filters)));
        }

        $places = array_flip($kept->openIds);

        return $open->sortBy(static fn (InboxContract $chat): int => $places[$chat->id] ?? -1)->values();
    }

    /**
     * The first of the chats the actor still takes part in; none when all are gone or archived.
     *
     * @param  list<string>  $chatIds
     * @param  Actor  $actor
     * @return Option<InboxContract>
     */
    private function firstActiveOf(array $chatIds, Actor $actor): Option
    {
        if ($chatIds === []) {
            return new None();
        }

        $filters = InboxFilters::forActor($actor)->listed()->matching(ArchiveFilter::Active)->only($chatIds);
        $active = $this->inboxes->findMany($filters)->keyBy('id');
        $firstId = array_find($chatIds, $active->has(?));

        return Option::fromValue($firstId)->map(static fn (string $chatId): InboxContract => $active[$chatId]);
    }
}
