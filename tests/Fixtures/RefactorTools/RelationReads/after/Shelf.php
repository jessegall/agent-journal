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
    /**
     * The records of books() that ofWriter($writer) keeps.
     *
     * @return HasMany<Book, $this>
     */
    public function booksOfWriter(string $writer): HasMany
    {
        return $this->books()->ofWriter($writer);
    }
    /**
     * The records of books() that lent()->ofWriters($writers) keeps.
     *
     * @param  list<string>  $writers
     * @return HasMany<Book, $this>
     */
    public function booksLentOfWriters(array $writers): HasMany
    {
        return $this->books()->lent()->ofWriters($writers);
    }

    public function label(): HasOne
    {
        return $this->hasOne(Label::class);
    }

    public function title(string $writer): string
    {
        if (! $this->hasBooksOfWriter($writer)) {
            return 'Empty';
        }

        $bookIds = $this->booksOfWriterIds($writer);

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
