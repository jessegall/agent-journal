<?php

declare(strict_types=1);

namespace Domain\Chat\Support\Docking;

use App\Actors\ActorReference;
use App\Actors\Contracts\CurrentActor;
use App\Inboxes\Models\Inbox;
use Domain\Chat\Contracts\Docking\CardContext;
use Domain\Chat\Contracts\Docking\CardEncoder;
use Domain\Chat\Contracts\Docking\DestinationGate;
use Domain\Chat\Contracts\Docking\DockableProvider;
use Domain\Chat\Contracts\Docking\DockRegistry;
use Domain\Chat\Data\DockedSourceData;
use Domain\Chat\Data\DockListData;
use Domain\Chat\Data\DockPageData;
use Domain\Chat\Enums\DockedStatus;
use Domain\Chat\Exceptions\DockCardInvalid;
use Domain\Chat\Exceptions\DockDefinitionInvalid;
use Domain\Chat\Exceptions\ElementMapInvalid;
use Domain\Chat\Models\DockEntry;
use Domain\Chat\Support\Cards\DockCard;
use Domain\Chat\Support\Cards\DockIdentity;
use Domain\Chat\Support\Wire\EncodedCard;
use Illuminate\Container\Container;
use Illuminate\Contracts\Encryption\Encrypter;
use Illuminate\Database\Eloquent\Collection;

/**
 * One page of the cards docked in a chat, as the viewer may see them: entries read newest first in
 * batches, each type's cards composed by its owner in one batch, then put back in entry order. A page stops at its
 * card limit, its scan limit or its byte budget, and never says what it left out or why.
 */
final readonly class DockPageReader
{
    public const int CARD_LIMIT = 50;

    public const int LARGEST_CARD_LIMIT = 100;

    public const int SCAN_LIMIT = 100;

    public const int BATCH_LIMIT = 50;

    public const int BYTE_LIMIT = 256 * 1024;

    private const string UNOPENED_CHAT = 'unopened';

    public function __construct(
        private CurrentActor $actors,
        private DockRegistry $registry,
        private CardEncoder $encoder,
        private DestinationGate $gate,
        private Encrypter $encrypter,
        private Container $container,
    ) {}

    /**
     * One page of the chat's docked sources the actor may read; a chat not yet opened shows none.
     */
    public function page(
        Inbox|null $inbox,
        string|null $token,
        int $limit = self::CARD_LIMIT,
    ): DockPageData {
        $actor = $this->actors->actor();
        $viewer = "{$actor->type}:{$actor->id}";
        $inboxKey = $inbox === null ? self::UNOPENED_CHAT : $inbox->id;
        $first = DockCursor::start($viewer, $inboxKey);
        $end = DockCursor::end($viewer, $inboxKey);

        $start = $this->start($token, $first, $viewer, $inboxKey);

        if ($inbox === null || $start->hasEnded) {
            return new DockPageData([], $end->token($this->encrypter), false);
        }

        return $this->readFrom($inbox, $start, $end, $actor, $limit);
    }

    /**
     * The cards of records the chat's lines show, by the line that shows each, composed for the actor; a record the
     * actor may not read, or whose owner no longer composes it, has no card.
     *
     * @param  array<string, DockIdentity>  $sources  each record by the key of the line that shows it
     * @return array<string, EncodedCard>
     */
    public function cardsOf(array $sources): array
    {
        $composed = $this->composedSources(array_values($sources), $this->gate->contextFor($this->actors->actor()));
        $cards = [];

        foreach ($sources as $key => $source) {
            foreach ($composed->find($source) as $card) {
                $cards[$key] = $this->encoder->encode($card, $key, $source);
            }
        }

        return $cards;
    }

    public function of(Inbox $inbox, int $limit): DockListData
    {
        $page = $this->page($inbox, null, $limit);
        $shown = [];

        foreach ($page->cards as $card) {
            $shown[$card->entryId] = $card;
        }

        $entries = DockEntry::query()
            ->inInbox($inbox)
            ->byAssignedAt()
            ->limit($limit + 1)
            ->get();

        $listed = $entries->take($limit)->map(
            fn (DockEntry $entry) => self::listed($entry, $shown[$entry->id] ?? null),
        );

        return DockListData::from([
            'inboxId' => $inbox->id,
            'entries' => array_values($listed->all()),
            'hasMore' => $entries->count() > $limit,
        ]);
    }

    /**
     * @return Collection<int, DockEntry>
     */
    private function batchAfter(Inbox $inbox, DockCursor $location): Collection
    {
        return DockEntry::query()
            ->inInbox($inbox)
            ->olderThan($location->assignedAt, $location->entryId)
            ->newestAssignedFirst()
            ->limit(self::BATCH_LIMIT)
            ->get();
    }

    /**
     * Each type's cards composed by its owner, one batch per type; a type no longer registered, or an owner that
     * composes a card against the card language, shows none of its cards.
     *
     * @param  Collection<int, DockEntry>  $entries
     */
    private function composed(Collection $entries, CardContext $context): DockCards
    {
        $sources = array_values($entries->map(fn (DockEntry $entry) => $entry->source)->all());

        return $this->composedSources(
            $sources,
            $context,
        );
    }

    /**
     * @param  list<DockIdentity>  $sources
     */
    private function composedSources(array $sources, CardContext $context): DockCards
    {
        $cards = new DockCards();

        foreach (collect($sources)->groupBy(fn (DockIdentity $source) => $source->type) as $type => $ofType) {
            try {
                $definition = $this->registry->definition((string) $type);
                /**
                 * @var DockableProvider $provider
                 */
                $provider = $this->container->make($definition->provider);
                $ids = array_values($ofType->map(fn (DockIdentity $source) => $source->id)->all());

                foreach ($provider->cardsFor($definition, $ids, $context) as $composed) {
                    $cards->add($composed);
                }
            } catch (DockDefinitionInvalid|DockCardInvalid) {
                continue;
            }
        }

        return $cards;
    }

    private function encoded(DockCard $card, DockEntry $entry): EncodedCard
    {
        try {
            return $this->encoder->encode($card, $entry->id, $entry->source);
        } catch (ElementMapInvalid) {
            return EncodedCard::headerOnly($entry->id, $entry->source, $card->header);
        }
    }

    private static function listed(DockEntry $entry, EncodedCard|null $card): DockedSourceData
    {
        $entryResource = $entry->asResource();

        return DockedSourceData::from([
            'entryId' => $entryResource->id,
            'type' => $entryResource->dockableType,
            'sourceId' => $entryResource->dockableId,
            'title' => $card === null ? '' : $card->accessibleName,
            'status' => $card === null ? DockedStatus::Unavailable : DockedStatus::Shown,
        ]);
    }

    private function start(string|null $token, DockCursor $first, string $viewer, string $inboxKey): DockCursor
    {
        if ($token === null) {
            return $first;
        }

        return DockCursor::read($this->encrypter, $token, $viewer, $inboxKey)->getOrElse($first);
    }

    private function readFrom(
        Inbox $inbox,
        DockCursor $start,
        DockCursor $end,
        ActorReference $actor,
        int $limit,
    ): DockPageData {
        $context = $this->gate->contextFor($actor);
        $cards = [];
        $bytes = 0;
        $scanned = 0;
        $location = $start;
        $wanted = max(1, min($limit, self::LARGEST_CARD_LIMIT));

        while ($scanned < self::SCAN_LIMIT) {
            $batch = $this->batchAfter($inbox, $location);
            $composed = $this->composed($batch, $context);

            foreach ($batch as $entry) {
                $scanned++;
                $card = $composed->find($entry->source);
                $next = DockCursor::after($start->viewer, $start->conversation, $entry->assigned_at, $entry->id);

                if ($card->isEmpty()) {
                    $location = $next;

                    continue;
                }

                $encoded = $this->encoded($card->get(), $entry);
                $size = strlen((string) json_encode($encoded));

                if ($bytes + $size > self::BYTE_LIMIT) {
                    return new DockPageData($cards, $location->token($this->encrypter), true);
                }

                $cards[] = $encoded;
                $bytes += $size;
                $location = $next;

                if (count($cards) === $wanted) {
                    return new DockPageData($cards, $location->token($this->encrypter), true);
                }
            }

            if ($batch->count() < self::BATCH_LIMIT) {
                return new DockPageData($cards, $end->token($this->encrypter), false);
            }
        }

        return new DockPageData($cards, $location->token($this->encrypter), true);
    }
}
