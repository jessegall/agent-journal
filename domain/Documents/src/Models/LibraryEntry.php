<?php

declare(strict_types=1);

namespace Domain\Documents\Models;

use App\Mcp\Concerns\BoundedReads;
use App\Mcp\Concerns\Linkable;
use App\Records\Contracts\ReadableModel;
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
final class LibraryEntry extends JournalModel implements ReadableModel
{
    use BoundedReads;
    use Linkable;

    public const string DOCUMENT = 'doc';

    public const string REPORT = 'report';

    public $incrementing = false;

    protected $table = 'documents';

    protected $keyType = 'string';

    // ----------[ Transformers ]----------

    public function asResource(): LibraryEntryResource
    {
        return LibraryEntryResource::from($this);
    }

    // ----------[ Scopes ]----------

    /**
     * Every published document and report, newest first, read as rows of this model's own table name.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function published(Builder $query): void
    {
        $union = Document::query()->libraryEntries();

        $query->fromSub($union, $this->getTable())->newestFirst();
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
}
