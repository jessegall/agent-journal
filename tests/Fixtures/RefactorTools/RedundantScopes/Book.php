<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\RedundantScopes;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

final class Book extends Model
{
    #[Scope]
    protected function withId(Builder $query, string $id): void
    {
        $query->whereKey($id);
    }

    #[Scope]
    protected function withIds(Builder $query, array $ids): void
    {
        $query->whereIn('id', $ids);
    }

    #[Scope]
    protected function newestFirst(Builder $query): void
    {
        $query->orderByDesc('created_at');
    }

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
