<?php

declare(strict_types=1);

namespace Tests\Fixtures\RecordTypeNames;

use App\Engine\Records\RecordReference;

/**
 * Names a record type in every way there is.
 */
final readonly class ShelfLock
{
    private const string SHELF_TYPE = 'shelf';

    public function byClass(string $shelfId): RecordReference
    {
        return RecordReference::to(Shelf::class, $shelfId);
    }

    /**
     * A key whose first word no domain registers.
     */
    public function freeKeyOf(string $shelfId): string
    {
        return "lock:{$shelfId}";
    }

    public function keyOf(string $shelfId): string
    {
        return "shelf:{$shelfId}";
    }

    public function isOfShelf(string $key): bool
    {
        return str_starts_with($key, 'shelf:');
    }

    public function referenceOf(string $shelfId): RecordReference
    {
        return new RecordReference('shelf', $shelfId);
    }

    public function typeOf(): string
    {
        return self::SHELF_TYPE;
    }

    public function tokenOf(string $shelfId): string
    {
        return "[[shelf:{$shelfId}]]";
    }
}
