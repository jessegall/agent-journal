<?php

declare(strict_types=1);

namespace Tests\Fixtures\ModelReads;

use Spatie\LaravelData\Resource;
use App\Engine\Domains\RootModel;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;
use PhpOption\Option;

final class Shelf extends RootModel
{
    public function books(): HasMany
    {
        return $this->hasMany(Book::class);
    }

    public function booksOf(string $writer): HasMany
    {
        return $this->books()->ofWriter($writer);
    }

    public function lentBooks(): Collection
    {
        return $this->books()->lent()->get();
    }

    public function hasBook(string $id): bool
    {
        return $this->books()->whereKey($id)->exists();
    }

    public static function named(string $name): Option
    {
        return self::query()->withName($name)->option();
    }

    public function removeBooksOf(string $writer): void
    {
        $this->booksOf($writer)->delete();
    }

    private static function assertNameFree(string $name): bool
    {
        return ! self::query()->withName($name)->exists();
    }

    public function booksSince(Option $since): HasMany
    {
        return $this->books();
    }

    public function asResource(): Resource
    {
        return ShelfResource::from($this);
    }

    private static function nextNumber(): int
    {
        return self::query()->count() + 1;
    }

    protected function assertNotLentOut(): void
    {
        if (self::query()->lent()->exists()) {
            throw new \RuntimeException();
        }
    }

    public static function closeAll(): void
    {
        foreach (self::query()->lent()->get() as $shelf) {
            $shelf->delete();
        }
    }
}
