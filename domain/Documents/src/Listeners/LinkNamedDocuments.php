<?php

declare(strict_types=1);

namespace Domain\Documents\Listeners;

use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\MessageContract;
use Domain\Core\Inboxes\Events\MessageCreated;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Documents\Models\Document;
use Domain\Documents\Support\AgentDocumentLinker;

/**
 * Links each document a new message names, such as document 12 or the address of its page, to the agents in the chat.
 */
final readonly class LinkNamedDocuments
{
    /**
     * A document named by its number or its id, in words, as a reference or in an address.
     */
    private const string NAMED_DOCUMENT = '~\bdoc(?:ument)?s?[ #:/]{1,2}(?:(?<number>\d{1,9})\b|(?<id>[0-9a-z]{26})\b)~i';

    public function __construct(private InboxesApi $inboxes, private AgentDocumentLinker $linker) {}

    /**
     * Links every document the message names to the agents that are in its inbox.
     */
    public function handle(MessageCreated $created): void
    {
        $documentIds = $this->inboxes->findMessage($created->messageId)
            ->map(fn (MessageContract $message): array => $this->documentIdsIn($message->body))
            ->getOrElse([]);

        if ($documentIds === []) {
            return;
        }

        $memberIds = $this->inboxes->find($created->inboxId, InboxFilters::all()->withMembers())
            ->map(static fn (InboxContract $inbox): array => $inbox->memberActorIds())
            ->getOrElse([]);

        foreach ($documentIds as $documentId) {
            $this->linker->link($documentId, ...$memberIds);
        }
    }

    /**
     * The ids of the documents the text names; a name of no document gives none.
     *
     * @param  string  $text
     * @return list<string>
     */
    private function documentIdsIn(string $text): array
    {
        preg_match_all(self::NAMED_DOCUMENT, $text, $named);

        $numbers = array_map(intval(...), array_filter($named['number']));
        $ids = array_map(mb_strtolower(...), array_filter($named['id']));

        if ($numbers === [] && $ids === []) {
            return [];
        }

        return Document::query()->named(array_values($numbers), array_values($ids))->pluck('id')->values()->all();
    }
}
