<?php

declare(strict_types=1);

namespace App\Deprecated\Records;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Actors\Contracts\CurrentActor;
use App\Deprecated\Actors\Enums\ActorAbility;
use App\Messages\Models\Message;
use App\Deprecated\Models\Support\JournalBuilder;
use App\Deprecated\Records\Concerns\ProvidesModelRecords;
use App\Deprecated\Records\Contracts\RecordProvider;
use App\Deprecated\Records\Pages\Data\RecordCard;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Database\Eloquent\Model;

/**
 * Messages as linkable records, kept as private as their inboxes keep them: an agent reads only the messages of its
 * inboxes and is answered about any other as if it did not exist, and a user reads every one. A card shows the first
 * line.
 *
 * @deprecated
 */
#[Scoped]
final readonly class MessageLinkSource implements RecordProvider
{
    /**
     * @use ProvidesModelRecords<Message>
     */
    use ProvidesModelRecords;

    public function __construct(private CurrentActor $actors) {}

    public function referenceWord(): string
    {
        return 'message';
    }

    protected function linkType(): string
    {
        return Message::linkType();
    }

    protected function readableRecords(): JournalBuilder
    {
        $reader = $this->actors->actor();

        if (ActorAbility::ReadsEveryMessage->isHeldBy($reader)) {
            return Message::query();
        }

        $actor = ActorReference::fromStored($reader->actorType(), $reader->actorId());

        return Message::query()->inInboxesOf($actor);
    }

    protected function cardOf(Model $record): RecordCard
    {
        $title = strtok($record->body, "\n") ?: $record->body;

        return $this->numberedCard(
            $record,
            "message {$record->number}",
            $title,
        );
    }

    /**
     * A message is linked by whoever may read it; reading it is what changing its links needs.
     */
    protected function canChange(Model $record): bool
    {
        return true;
    }
}
