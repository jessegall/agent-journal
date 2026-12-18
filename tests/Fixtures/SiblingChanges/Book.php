<?php

declare(strict_types=1);

namespace Tests\Fixtures\SiblingChanges;

use App\Engine\Domains\ChildModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A book that sticks its sibling labels on itself, which is the shelf's work, and tears its own pages, which is its
 * own.
 */
final class Book extends ChildModel
{
    public function root(): BelongsTo
    {
        return $this->belongsTo(Shelf::class);
    }

    /**
     * @param  list<Label>  $labels
     * @param  list<Page>  $pages
     */
    public function tidy(Label $first, array $labels, array $pages): void
    {
        $first->stickOn($this);

        foreach ($labels as $label) {
            $label->stickOn($this);
        }

        foreach ($pages as $page) {
            $page->tear();
        }

        $this->save();
    }

    public function asResource(): \Spatie\LaravelData\Resource
    {
        return BookResource::from($this);
    }
}
