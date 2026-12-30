<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\RelationApi;

use App\Engine\Domains\ChildModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A book on a shelf, lent from a library or not.
 *
 * @property string $shelf_id
 * @property string|null $lent_from_id
 * @property string|null $lent_by_id
 */
final class Book extends ChildModel
{
    public static function create(Shelf $shelf, string $title): self
    {
        return new self();
    }

    /**
     * @return BelongsTo<Shelf, $this>
     */
    public function shelf(): BelongsTo
    {
        return $this->belongsTo(Shelf::class);
    }

    /**
     * @return BelongsTo<Library, $this>
     */
    public function lentFrom(): BelongsTo
    {
        return $this->belongsTo(Library::class, 'lent_from_id');
    }

    /**
     * @return BelongsTo<Library, $this>
     */
    public function lender(): BelongsTo
    {
        return new PageLibraryRelation(Library::query(), $this, 'lent_by_id', 'id', 'lender');
    }

    /**
     * Lends the book from another library.
     */
    public function assignLentFrom(Library $library): void
    {
        $this->setLentFrom($library);
    }
}
