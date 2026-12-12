<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\RelationApi;

use App\Engine\Domains\RootModel;
use Illuminate\Database\Eloquent\Relations\HasMany;

final class Shelf extends RootModel
{
    public function books(): HasMany
    {
        return $this->hasMany(Book::class);
    }

    public function labels(): HasMany
    {
        return $this->hasMany(Label::class);
    }
}
