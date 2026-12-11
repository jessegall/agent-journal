<?php

declare(strict_types=1);

namespace Tests\Fixtures\ChildCreation;

use App\Engine\Domains\RootModel;

final class Shelf extends RootModel
{
    public static function create(): self
    {
        return new self();
    }
}
