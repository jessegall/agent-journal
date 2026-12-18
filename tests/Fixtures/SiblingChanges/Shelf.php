<?php

declare(strict_types=1);

namespace Tests\Fixtures\SiblingChanges;

use App\Engine\Domains\RootModel;

/**
 * The root whose children are books and labels.
 */
final class Shelf extends RootModel {

    public function asResource(): \Spatie\LaravelData\Resource
    {
        return ShelfResource::from($this);
    }
}
