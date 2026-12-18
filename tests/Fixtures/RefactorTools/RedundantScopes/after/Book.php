<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\RedundantScopes;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

final class Book extends Model
{
    #[Scope]
    protected function newestFirstWithTies(Builder $query): void
    {
        $query->orderByDesc('created_at')->orderByDesc('id');
    }

    #[Scope]
    protected function byAuthor(Builder $query, string $author): void
    {
        $query->where('author', $author);
    }

    #[Scope]
    protected function lastOfEachAuthor(Builder $query): void
    {
        $query->whereIn('id', self::query()->selectRaw('max(id)')->groupBy('author'));
    }
}
