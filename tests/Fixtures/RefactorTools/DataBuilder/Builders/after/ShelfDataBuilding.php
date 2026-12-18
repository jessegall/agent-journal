<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\DataBuilder\Builders;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Exceptions\BuildIncomplete;
use App\Engine\Data\ValueBuilding;
use Carbon\CarbonImmutable;
use PhpOption\Option;
use Spatie\LaravelData\Optional;
use Tests\Fixtures\RefactorTools\DataBuilder\ShelfData;

/**
 * Builds a ShelfData one value at a time; written by data-builder, do not edit by hand.
 */
#[Generated('data-builder')]
final class ShelfDataBuilding extends ValueBuilding
{
    /**
     * The values the class cannot be built without.
     */
    private const array REQUIRED = [
        'title',
        'books',
        'label',
        'tags',
        'openedAt',
    ];

    /**
     * The builder with the title set.
     */
    public function title(string $title): self
    {
        return $this->with('title', $title);
    }

    /**
     * The builder with the books set.
     *
     * @param  array<mixed>  $books
     * @return self
     */
    public function books(array $books): self
    {
        return $this->with('books', $books);
    }

    /**
     * The builder with the label set.
     *
     * @param  Option<string>|string  $label
     * @return self
     */
    public function label(mixed $label): self
    {
        return $this->with('label', $label);
    }

    /**
     * The builder with the tags set.
     *
     * @param  list<string>  $tags
     * @return self
     */
    public function tags(array $tags): self
    {
        return $this->with('tags', $tags);
    }

    /**
     * The builder with the opened at set.
     */
    public function openedAt(CarbonImmutable | Optional $openedAt): self
    {
        return $this->with('openedAt', $openedAt);
    }

    /**
     * The builder with the floor set.
     */
    public function floor(int | null $floor = null): self
    {
        return $this->with('floor', $floor);
    }

    /**
     * The ShelfData of the values set; refused while a required value is missing.
     *
     * @return ShelfData
     *
     * @throws BuildIncomplete
     */
    public function build(): ShelfData
    {
        return $this->built(ShelfData::class, self::REQUIRED);
    }
}
