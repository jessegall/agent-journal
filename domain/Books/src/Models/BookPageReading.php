<?php

declare(strict_types=1);

namespace Domain\Books\Models;

use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\ChildModel;
use App\Engine\Options\ClearableOption;
use Domain\Books\Models\Concerns\Api\BookPageReadingRelationApi;
use Domain\Books\Resources\BookPageReadingResource;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Override;

/**
 * The text of a page of a book as one reader saw it last.
 *
 * @property string $id
 * @property string $page_id
 * @property string $actor_id
 * @property ClearableOption<string> $body
 * @property int $text_version
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read BookPage $root
 *
 * @method static \App\Engine\Domains\ModelQuery<static> forActor(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorIds(list<string> $actorIds)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 *
 * @mixin \Eloquent
 */
#[Table('book_page_readings')]
final class BookPageReading extends ChildModel
{
    use BelongsToOneActor;
    use BookPageReadingRelationApi;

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
     * The first reading of the page by the actor. Made only by its page.
     */
    public static function create(BookPage $page, Actor $actor): self
    {
        $reading = new self();

        $reading->setActor($actor);
        $reading->setBookPage($page);

        $reading->keepTextOf($page);

        return $reading;
    }

    // ----------[ Mutations ]----------

    /**
     * Keeps the text of the page as it is now as what its reader saw last.
     */
    public function keepTextOf(BookPage $page): void
    {
        $this->body = $page->body;
        $this->text_version = $page->text_version;

        $this->touch();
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

    // ----------[ Predicates ]----------

    /**
     * Whether the text of the page changed since its reader saw it.
     */
    public function isBehind(BookPage $page): bool
    {
        return $this->text_version !== $page->text_version;
    }

    // ----------[ Getters ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): BookPageReadingResource
    {
        return BookPageReadingResource::from($this);
    }
}
