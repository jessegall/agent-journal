<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\Notes\Links;

use App\Deprecated\Models\Support\JournalBuilder;
use App\Deprecated\Records\Concerns\ProvidesModelRecords;
use App\Deprecated\Records\Contracts\RecordProvider;
use App\Deprecated\Records\Pages\Data\RecordCard;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Database\Eloquent\Model;
use Tests\Fixtures\Modules\Notes\Models\NoteSnapshot;

/**
 * NoteSnapshots as records, named note-snapshot 3: every actor reads them and nobody changes them.
 */
#[Scoped]
final readonly class NoteSnapshotLinkSource implements RecordProvider
{
    /**
     * @use ProvidesModelRecords<NoteSnapshot>
     */
    use ProvidesModelRecords;

    public function referenceWord(): string
    {
        return 'note-snapshot';
    }

    protected function linkType(): string
    {
        return NoteSnapshot::linkType();
    }

    protected function readableRecords(): JournalBuilder
    {
        return NoteSnapshot::query();
    }

    protected function cardOf(Model $record): RecordCard
    {
        return RecordCard::from([
            'type' => NoteSnapshot::linkType(),
            'id' => $record->id,
            'number' => (string) $record->number,
            'label' => "note-snapshot {$record->number}",
            'title' => 'NoteSnapshot',
            'abstract' => '',
            'route' => null,
        ]);
    }

    protected function canChange(Model $record): bool
    {
        return false;
    }
}
