<?php

declare(strict_types=1);

namespace Domain\Documents\Support\Links;

use Domain\Documents\Support\DocumentRevisionReader;
use App\Actors\Contracts\CurrentActor;
use App\Records\Concerns\ProvidesModelRecords;
use App\Records\Contracts\RecordProvider;
use App\Records\Pages\Data\RecordCard;
use App\Support\Eloquent\JournalBuilder;
use Domain\Documents\Models\Document;
use Domain\Documents\Support\RecordChangeGuard;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Database\Eloquent\Model;

/**
 * Documents as linkable records: published to every signed-in actor, and changed by a user or the agent that
 * created them, the same authority as settling.
 */
#[Scoped]
final readonly class DocumentLinkSource implements RecordProvider
{
    /**
     * @use ProvidesModelRecords<Document>
     */
    use ProvidesModelRecords;

    public function __construct(private RecordChangeGuard $changes, private CurrentActor $actors) {}

    public function referenceWord(): string
    {
        return 'doc';
    }

    protected function linkType(): string
    {
        return Document::linkType();
    }

    protected function readableRecords(): JournalBuilder
    {
        $this->actors->actor();

        return Document::query()->sharedPublished()->withCurrentRevisionCard();
    }

    protected function cardOf(Model $record): RecordCard
    {
        $revision = DocumentRevisionReader::current($record);

        return $this->numberedCard(
            $record,
            "doc {$record->number}",
            $revision->title,
            "/documents/docs/{$record->number}",
            $revision->abstract,
        );
    }

    protected function canChange(Model $record): bool
    {
        return $this->changes->canChange($record);
    }
}
