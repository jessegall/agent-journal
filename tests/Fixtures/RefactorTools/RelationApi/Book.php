<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\RelationApi;

use App\Engine\Domains\ChildModel;

final class Book extends ChildModel
{
    public static function create(Shelf $shelf, string $title): self
    {
        return new self();
    }
}
