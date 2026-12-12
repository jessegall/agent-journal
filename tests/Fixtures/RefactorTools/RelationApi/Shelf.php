<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\RelationApi;

use Spatie\LaravelData\Resource;
use App\Engine\Domains\RootModel;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Tests\Fixtures\RefactorTools\RelationApi\Paint\Color;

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

    /**
     * @param  list<Color>  $colors
     */
    public function labelsIn(array $colors, int $limit): HasMany
    {
        return $this->labels()->inColors($colors)->limit($limit);
    }

    public function asResource(): Resource
    {
        return ShelfResource::from($this);
    }
}
