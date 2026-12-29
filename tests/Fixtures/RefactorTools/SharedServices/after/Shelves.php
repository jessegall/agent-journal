<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\SharedServices;

use ArrayObject;
use Illuminate\Container\Attributes\Bind;
use Illuminate\Container\Attributes\Config;
use Illuminate\Container\Attributes\Scoped;

#[Scoped]
#[Bind(StoredShelfSource::class)]
interface ShelfSource {}

#[Scoped]
final readonly class ShelfCounter {}

final class ShelfLog extends ArrayObject {}

#[Scoped]
final readonly class ShelfReader {}

#[Scoped]
final readonly class StoredShelfSource implements ShelfSource
{
    public function __construct(#[Config('shelves.folder')] public string $folder) {}
}

final readonly class ShelfSorter {}

final readonly class Room
{
    public function __construct(public ShelfReader $reader, public ShelfSource $source, public ShelfCounter $counter) {}
}

final readonly class Hall
{
    public function __construct(public ShelfReader $reader, public StoredShelfSource $source, public ShelfSorter $sorter) {}
}

final readonly class Attic
{
    public function __construct(public ShelfReader $reader, public ShelfSource $source, public ShelfSorter $sorter) {}
}

final readonly class Shelf
{
    public function __construct(public string $label, public ShelfSorter $sorter) {}
}
