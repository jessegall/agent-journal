<?php

declare(strict_types=1);

namespace Tests\Fixtures\UnusedScopes;

use Illuminate\Database\Eloquent\Builder;

final class Reader
{
    public function lentBooks(): Builder
    {
        return Book::query()->lent();
    }

    public function tornBooks(): Builder
    {
        return Book::query()->scopes(['torn']);
    }
}
