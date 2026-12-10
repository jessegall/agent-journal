<?php

declare(strict_types=1);

namespace App\Notes\Support;

use App\Notes\Contracts\ListedTitle as ListedTitleContract;

final class ListedTitle implements ListedTitleContract
{
    public function titles(): array
    {
        return [];
    }
}
