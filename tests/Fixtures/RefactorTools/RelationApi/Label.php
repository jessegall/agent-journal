<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\RelationApi;

use App\Engine\Domains\ChildModel;
use Tests\Fixtures\RefactorTools\RelationApi\Paint\Color;

final class Label extends ChildModel
{
    /**
     * @param  list<Color>  $colors
     */
    public static function create(Shelf $shelf, array $colors): self
    {
        return new self();
    }
}
