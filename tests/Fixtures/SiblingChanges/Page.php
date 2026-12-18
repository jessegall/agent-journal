<?php

declare(strict_types=1);

namespace Tests\Fixtures\SiblingChanges;

use App\Engine\Domains\ChildModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A page of a book.
 */
final class Page extends ChildModel
{
    public function root(): BelongsTo
    {
        return $this->belongsTo(Book::class);
    }

    public function tear(): void
    {
        $this->delete();
    }

    public function asResource(): \Spatie\LaravelData\Resource
    {
        return PageResource::from($this);
    }
}
