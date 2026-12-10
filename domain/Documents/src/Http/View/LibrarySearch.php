<?php

declare(strict_types=1);

namespace Domain\Documents\Http\View;

use App\Http\Pages\ListPage\Contracts\SearchProvider;
use Illuminate\Database\Eloquent\Builder;

/**
 * Narrows the library to the documents whose published revision holds the words, and the reports whose text does.
 *
 * @deprecated
 */
final readonly class LibrarySearch implements SearchProvider
{
    public function searchFor(Builder $query, string $words): void
    {
        $query->scopes(['holdingWords' => [$words]]);
    }
}
