<?php

declare(strict_types=1);

namespace App\Messages;

use App\Actors\ActorReference;
use App\Agents\Contracts\EditorInboxReader;
use App\Messages\Models\Message;
use App\Models\Support\JournalBuilder;
use App\Search\Contracts\MessageSearch as MessageSearchContract;
use App\Search\Data\RecordLocation;
use App\Search\Dtos\AdmittedConstraint;
use App\Search\Dtos\RefreshCandidateQuery;
use App\Search\Dtos\SearchBatch;
use App\Search\Dtos\SearchQuery;
use App\Search\Dtos\SearchReader;
use App\Search\Dtos\SearchResult;
use App\Search\Dtos\TieredSearchSource;
use App\Search\Enums\ScoreTier;
use App\Search\TieredSearch;
use App\Support\Data\RecordIdentity;

/**
 * Searches message bodies through the shared bounded tiered search. Every read goes through the Message model,
 * so its visibility scope decides which messages exist for the reader before anything is matched, scored or
 * quoted, and follows that scope as it changes; a hidden message's words give no hit.
 *
 * @deprecated
 */
final readonly class MessageSearch implements MessageSearchContract
{
    public function __construct(
        private MessageSearchAccess $access,
        private TieredSearch $tiers,
        private EditorInboxReader $editors,
    ) {}

    public function search(SearchQuery|RefreshCandidateQuery $query): SearchBatch
    {
        $constraints = $this->access->constraints($query->reader);

        if ($constraints->recordIds->hasNoneAllowed()) {
            return SearchBatch::nothing();
        }

        return $this->tiers->search($query, new TieredSearchSource(
            admitted: fn () => $this->admitted($constraints, $query->reader),
            idColumn: 'id',
            titleColumn: 'body',
            columns: ['id', 'inbox_id', 'number', 'body'],
            titleOf: fn (Message $message): string => $message->body,
            hitOf: self::hitOf(...),
            admitsOpen: fn (string $messageId) => $this->access->admitsOpen($query->reader, $messageId),
            referenceOf: fn (): SearchResult|null => null,
        ));
    }

    /**
     * @return JournalBuilder<Message>
     */
    private function admitted(AdmittedConstraint $constraints, SearchReader $reader): JournalBuilder
    {
        $actor = ActorReference::fromStored($reader->actor->actorType(), $reader->actor->actorId());

        $query = Message::query()->inInboxesOf($actor);
        $this->editors->excludePrivateInboxes($query);

        return $constraints->applyTo($query);
    }

    private static function hitOf(Message $message, ScoreTier $tier): SearchResult
    {
        $firstLine = strtok(ltrim($message->body), "\n");

        $inboxId = (string) $message->inbox()->getParentKey();
        $inbox = new RecordLocation($inboxId, MessageSearchAccess::INBOX_LABEL);

        return SearchResult::shortened(
            (string) $firstLine,
            $message->body,
            new RecordIdentity(Message::linkType(), $message->id),
            $tier,
            $inbox,
        );
    }
}
