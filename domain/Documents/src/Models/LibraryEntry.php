<?php

declare(strict_types=1);

namespace Domain\Documents\Models;

use App\Support\Eloquent\JournalModel;
use Domain\Documents\Resources\LibraryEntryResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;

/**
 * One published document or report in the library, read from both tables at once so the library searches, filters and
 * pages them as one list: its type, its id, the revision a document shows, its attention and when it was made.
 *
 * @property string $type
 * @property string $id
 */
final class LibraryEntry extends JournalModel
{
    public const string DOCUMENT = 'doc';

    public const string REPORT = 'report';

    public $incrementing = false;

    protected $keyType = 'string';

    /**
     * Every published document and report, newest first.
     *
     * @return Builder<self>
     */
    public static function published(): Builder
    {
        $union = Document::query()->libraryEntries();

        return self::query()->fromSub($union, 'library_entries')->newestFirst();
    }

    /**
     * The documents whose published revision holds the words and the reports whose text does; a report's id is never
     * a document's, so the ids found among reports name only reports.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function holdingWords(Builder $query, string $words): void
    {
        $revisionIds = DocumentRevision::query()->idsMatching($words);
        $reportIds = Report::query()->idsMatching($words);

        $query->where(fn (Builder $found) => $found->whereIn('revision_id', $revisionIds)->orWhereIn('id', $reportIds));
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function newestFirst(Builder $query): void
    {
        $query->orderByDesc('created_at')->orderByDesc('id');
    }

    public function asResource(): LibraryEntryResource
    {
        return LibraryEntryResource::from($this);
    }
}
