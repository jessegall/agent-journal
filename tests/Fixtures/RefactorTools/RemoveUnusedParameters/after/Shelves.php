<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\RemoveUnusedParameters;

final readonly class ShelvesStore
{
    public function create(string $actorId, string $label): string
    {
        return $label;
    }
}

final readonly class ShelfPage
{
    public function __construct(private ShelvesStore $shelves) {}

    public function stock(): string
    {
        $store = $this->shelves;

        return $this->shelves->create('actor', 'Fiction').$store->create(actorId: 'actor', label: 'Poetry');
    }

    public function stockWith(ShelvesStore $shelves, object $unknown): string
    {
        return $shelves->create('actor', 'Plays').$unknown->create('actor', 'kept');
    }
}
