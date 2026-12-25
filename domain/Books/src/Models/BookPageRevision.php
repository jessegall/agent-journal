<?php

declare(strict_types=1);

namespace Domain\Books\Models;

use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Attributes\SequenceNumber;
use App\Engine\Domains\ChildModel;
use App\Engine\Domains\Concerns\HoldsTextVersion;
use App\Engine\Domains\Contracts\TextRevision;
use App\Engine\Options\ClearableOption;
use Domain\Books\Models\Concerns\Api\BookPageRevisionRelationApi;
use Domain\Books\Resources\BookPageRevisionResource;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Override;

/**
 * One saved text of a page of a book: its title and body as they were saved, and who saved them.
 *
 * @property string $id
 * @property string $page_id
 * @property int $number
 * @property string $actor_id
 * @property string $title
 * @property ClearableOption<string> $body
 * @property Carbon $created_at
 * @property-read BookPage $root
 *
 * @method static \App\Engine\Domains\ModelQuery<static> forActor(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newestNumberFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> withNumber(int $number)
 *
 * @mixin \Eloquent
 */
#[SequenceNumber('number')]
#[Table('book_page_revisions')]
final class BookPageRevision extends ChildModel implements TextRevision
{
    use BelongsToOneActor;
    use BookPageRevisionRelationApi;
    use HoldsTextVersion;

    /**
     * A version is written once, so it has no time of change.
     */
    public const string|null UPDATED_AT = null;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function casts(): array
    {
        return ['body' => ClearableOption::class];
    }

    // ----------[ Constructors ]----------

    /**
     * The page's text as it is now, numbered one past its last revision. Made only by its page.
     */
    public static function create(BookPage $page, Actor $actor): self
    {
        $revision = new self();

        $revision->setActor($actor);

        $revision->setBookPage($page);

        $revision->keepTextOf($page);

        return $revision;
    }

    // ----------[ Relations ]----------

    /**
     * @return BelongsTo<BookPage, $this>
     */
    #[Override]
    public function root(): BelongsTo
    {
        return $this->belongsTo(BookPage::class, 'page_id');
    }

    // ----------[ Getters ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): BookPageRevisionResource
    {
        return BookPageRevisionResource::from($this);
    }
}
