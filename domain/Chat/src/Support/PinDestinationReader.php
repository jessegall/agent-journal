<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use Domain\Chat\Data\RecordCardData;
use Domain\Chat\Dto\PinDestination;
use Domain\Chat\Dto\ShownDestination;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\MessageHeader;
use Domain\Core\Inboxes\MessageFilters;
use Domain\Core\Inboxes\MessageHeaders;

/**
 * Reads what the pins of a chat open: web addresses, records with a card and messages of the chat itself.
 */
final readonly class PinDestinationReader
{
    public function __construct(
        private InboxesApi $inboxes,
        private RecordCardRegistry $cards,
        private RecordPanelRegistry $panels,
    ) {}

    /**
     * How each of them shows in the chat, by its text; one that is gone or cannot be opened from the chat is left out.
     *
     * @param  string  $inboxId
     * @param  list<PinDestination>  $destinations
     * @return array<string, ShownDestination>
     */
    public function shownIn(string $inboxId, array $destinations): array
    {
        $messages = $this->messagesOf($inboxId, $destinations);
        $cards = $this->cardsOf($destinations);
        $shown = [];

        foreach ($destinations as $destination) {
            foreach ($this->shownOf($inboxId, $destination, $messages, $cards) as $found) {
                $shown[$destination->text] = $found;
            }
        }

        return $shown;
    }

    /**
     * How one of them shows; none for one that is gone.
     *
     * @param  string  $inboxId
     * @param  PinDestination  $destination
     * @param  array<string, MessageHeader>  $messages
     * @param  array<string, RecordCardData>  $cards
     * @return Option<ShownDestination>
     */
    private function shownOf(string $inboxId, PinDestination $destination, array $messages, array $cards): Option
    {
        if ($destination->isWebAddress()) {
            return new Some(ShownDestination::ofWebAddress($destination->text));
        }

        foreach ($destination->reference() as $reference) {
            if ($destination->isMessage()) {
                return Option::fromArraysValue($messages, $reference->id)->map(ShownDestination::ofMessage(...));
            }

            return $this->shownRecordOf($inboxId, $reference, $cards);
        }

        return new None();
    }

    /**
     * How a record shows: as its card, opened beside the chat where it has a place there and else on its own page.
     *
     * @param  string  $inboxId
     * @param  RecordReference  $record
     * @param  array<string, RecordCardData>  $cards
     * @return Option<ShownDestination>
     */
    private function shownRecordOf(string $inboxId, RecordReference $record, array $cards): Option
    {
        foreach (Option::fromArraysValue($cards, $record->toText()) as $card) {
            $href = $this->panels->addressOf($inboxId, $record)->getOrElse($card->href);

            return new Some(ShownDestination::ofCard($card, $href));
        }

        return new None();
    }

    /**
     * The messages of the chat among them, by their id.
     *
     * @param  string  $inboxId
     * @param  list<PinDestination>  $destinations
     * @return array<string, MessageHeader>
     */
    private function messagesOf(string $inboxId, array $destinations): array
    {
        $messages = array_filter($destinations, static fn (PinDestination $one): bool => $one->isMessage());
        $messageIds = array_column(self::referencesOf($messages), 'id');

        if ($messageIds === []) {
            return [];
        }

        $filters = MessageFilters::inInbox($inboxId)->only(...$messageIds);

        return $this->inboxes->findMessages($filters, new MessageHeaders())
            ->keyBy(static fn (MessageHeader $message): string => $message->id)
            ->all();
    }

    /**
     * The cards of the records among them, by the text of their reference.
     *
     * @param  list<PinDestination>  $destinations
     * @return array<string, RecordCardData>
     */
    private function cardsOf(array $destinations): array
    {
        $records = array_filter(self::referencesOf($destinations), $this->isPinnable(...));

        return $this->cards->cardsOf(array_values($records));
    }

    /**
     * Whether the record can be pinned: one whose card belongs to the chat that made it cannot.
     */
    private function isPinnable(RecordReference $record): bool
    {
        return ! $this->cards->showsOnlyWhereMarked($record);
    }

    /**
     * The records and messages they name.
     *
     * @param  array<int, PinDestination>  $destinations
     * @return list<RecordReference>
     */
    private static function referencesOf(array $destinations): array
    {
        $references = [];

        foreach ($destinations as $destination) {
            array_push($references, ...$destination->reference());
        }

        return $references;
    }
}
