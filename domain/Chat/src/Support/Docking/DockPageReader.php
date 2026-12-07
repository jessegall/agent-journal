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
use Domain\Chat\Data\OversizedDockCardData;
use Domain\Chat\Enums\DockedStatus;
use Domain\Chat\Models\Chat;
use Domain\Chat\Models\DockEntry;
use Domain\Chat\Support\Cards\DockIdentity;
use Domain\Chat\Support\Wire\EncodedCard;
use Illuminate\Container\Container;
use Illuminate\Contracts\Encryption\Encrypter;
use Illuminate\Support\Collection;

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

        if ($this->hasNoDockPage($inbox, $start)) {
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
        $composed = $this->composedSources(array_values($sources), $this->gate->context());
        $cards = [];

        foreach ($sources as $key => $source) {
            foreach ($composed->find($source) as $card) {
                $cards[$key] = $this->encoder->encode($card, $key, $source);
            }
        }

        return $cards;
    }

    public function accepts(Inbox $inbox, string $token): bool
    {
        return DockCursor::read($this->encrypter, $token, $this->actors->actor()->text(), $inbox->id)->isDefined();
    }

    public function of(Inbox $inbox, int $limit): DockListData
    {
        $page = $this->page($inbox, null, $limit);
        $shown = [];

        foreach ($page->cards as $card) {
            if ($this->isEncodedCard($card)) {
                $shown[$card->entryId] = $card;
            }
        }

        $entries = Chat::createForInbox($inbox)->dockEntriesByAssignedAt($limit + 1);

        $listed = $entries->take($limit)->map(
            fn (DockEntry $entry) => self::listed($entry, $shown[$entry->id] ?? null),
        );

        return DockListData::from([
            'inboxId' => $inbox->id,
            'entries' => [...$listed],
            'hasMore' => $entries->count() > $limit,
        ]);
    }

    /**
     * @return Collection<int, DockEntry>
     */
    private function batchAfter(Inbox $inbox, DockCursor $location): Collection
    {
        $assignedAt = $location->assignedAt;

        return Chat::createForInbox($inbox)->dockEntriesOlderThan($assignedAt, $location->entryId, self::BATCH_LIMIT);
    }

    /**
     * Each type's cards composed by its owner, one batch per type that remains registered.
     *
     * @param  Collection<int, DockEntry>  $entries
     */
    private function composed(Collection $entries, CardContext $context): DockCardRegistry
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
    private function composedSources(array $sources, CardContext $context): DockCardRegistry
    {
        $cards = new DockCardRegistry();

        foreach (collect($sources)->groupBy(fn (DockIdentity $source) => $source->type) as $type => $ofType) {
            $dockType = (string) $type;

            if (! $this->registry->offersDock($dockType)) {
                continue;
            }

            $definition = $this->registry->definition($dockType);
            /** @var DockableProvider $provider */
            $provider = $this->container->make($definition->provider);
            $ids = array_values($ofType->map(fn (DockIdentity $source) => $source->id)->all());

            foreach ($provider->cardsFor($definition, $ids, $context) as $composed) {
                $cards->add($composed);
            }
        }

        return $cards;
    }

    private static function listed(DockEntry $entry, EncodedCard|null $card = null): DockedSourceData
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
        $context = $this->gate->context();
        $cards = [];
        $bytes = strlen(json_encode(new DockPageData([], $end->token($this->encrypter), true), JSON_THROW_ON_ERROR));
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

                $encoded = $this->encoder->encode($card->get(), $entry->id, $entry->source);

                if ($this->cannotFitFirstCard($encoded, $bytes, $cards)) {
                    $encoded = OversizedDockCardData::from(['entryId' => $entry->id]);
                }

                $size = 1 + strlen(json_encode($encoded, JSON_THROW_ON_ERROR));

                if ($bytes + $size > self::BYTE_LIMIT) {
                    return new DockPageData($cards, $location->token($this->encrypter), true);
                }

                $cards[] = $encoded;
                $bytes += $size;
                $location = $next;

                if ($this->fillsPage($cards, $wanted)) {
                    return new DockPageData($cards, $location->token($this->encrypter), true);
                }
            }

            if ($batch->count() < self::BATCH_LIMIT) {
                return new DockPageData($cards, $end->token($this->encrypter), false);
            }
        }

        return new DockPageData($cards, $location->token($this->encrypter), true);
    }

    /** @param  array<array-key, mixed>  $cards */
    private function fillsPage(array $cards, mixed $wanted): bool
    {
        return count($cards) === $wanted;
    }

    /** @phpstan-assert-if-false !=null $inbox */
    private function hasNoDockPage(
        \App\Inboxes\Models\Inbox|null $inbox,
        \Domain\Chat\Support\Docking\DockCursor $start,
    ): bool
    {
        return $inbox === null || $start->hasEnded;
    }

    /** @phpstan-assert-if-true \Domain\Chat\Support\Wire\EncodedCard $card */
    private function isEncodedCard(
        \Domain\Chat\Data\OversizedDockCardData|\Domain\Chat\Support\Wire\EncodedCard $card,
    ): bool
    {
        return $card instanceof EncodedCard;
    }

    /**
     * @param  array<array-key, mixed>  $cards
     * @phpstan-assert-if-true =array{} $cards
     */
    private function cannotFitFirstCard(\Domain\Chat\Support\Wire\EncodedCard $encoded, int $bytes, array $cards): bool
    {
        return strlen(json_encode($encoded, JSON_THROW_ON_ERROR)) + $bytes > self::BYTE_LIMIT
            && $cards === [];
    }
}
