<?php

declare(strict_types=1);

namespace App\Notes\Support;

use App\Notes\Contracts\ListedTitles as ListedTitlesContract;

final class ListedTitles implements ListedTitlesContract
{
    public function titles(): array
    {
        return [];
    }
}
