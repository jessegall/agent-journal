<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\RelationReads;

use Spatie\LaravelData\Resource;
use App\Engine\Domains\RootModel;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use PhpOption\Option;

final class Shelf extends RootModel
{
    /**
     * @return HasMany<Book, $this>
     */
    public function books(): HasMany
    {
        return $this->hasMany(Book::class);
    }

    public function label(): HasOne
    {
        return $this->hasOne(Label::class);
    }

    /**
     * @param  list<string>  $writers
     * @return Collection<int, Book>
     */
    public function lentBooks(array $writers): Collection
    {
        return $this->books()->lent()->ofWriters($writers)->get();
    }

    public function currentLabel(): Option
    {
        return $this->label()->option();
    }

    public function title(string $writer): string
    {
        if (! $this->books()->ofWriter($writer)->exists()) {
            return 'Empty';
        }

        $bookIds = $this->books()->ofWriter($writer)->pluck('id')->values()->all();

        return implode(', ', $bookIds);
    }

    public function removeLent(): void
    {
        $this->books()->lent()->delete();
    }

    public function highestPosition(): int
    {
        return (int) $this->books()->max('position');
    }

    public function newBooks(): Collection
    {
        $since = now()->subDay();

        return $this->books()->createdSince($since)->get();
    }

    public static function named(string $name): Option
    {
        return self::query()->withName($name)->option();
    }

    public function asResource(): Resource
    {
        return ShelfResource::from($this);
    }
}
