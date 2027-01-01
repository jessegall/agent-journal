<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\RowReadLocals;

/**
 * Reads shelves by their ids.
 */
final readonly class ShelfReader
{
    public function andRead(bool $show, string $id): bool
    {
        return $show && Shelf::query()->findOrFail($id)->isOpen();
    }

    public function orRead(bool $show, string $id): bool
    {
        return $show || Shelf::query()->findOrFail($id)->isOpen();
    }

    public function coalesced(?string $label, string $id): string
    {
        return $label ?? Shelf::query()->findOrFail($id)->label();
    }

    public function matched(bool $show, string $id): string
    {
        return match ($show) { true => Shelf::query()->findOrFail($id)->label(), false => 'closed' };
    }

    public function looping(string $shelfId): void
    {
        while (Shelf::query()->findOrFail($shelfId)->isOpen()) {
            $this->change();
        }
    }

    public function conditional(bool $show, string $shelfId): string
    {
        return $show ? Shelf::query()->findOrFail($shelfId)->label() : '';
    }

    public function changing(string $shelfId): string
    {
        return $this->change().Shelf::query()->findOrFail($shelfId)->label();
    }

    /**
     * The books on the shelf.
     *
     * @return list<string>
     */
    public function booksOf(string $shelfId): array
    {
        $shelf = Shelf::query()->findOrFail($shelfId);
        return $shelf->bookTitles();
    }

    /**
     * The shelf as it is sent out.
     */
    public function resourceOf(string $shelfId): object
    {
        return Shelf::query()->findOrFail($shelfId)->asResource();
    }

    /**
     * The label of the shelf beside another one.
     */
    public function labelBeside(string $shelfId, object $shelf): string
    {
        return $shelf->label.Shelf::query()->findOrFail($shelfId)->label();
    }
}
