<?php

declare(strict_types=1);

namespace Tests\Fixtures\SharedCode;

/**
 * A card that is read another way.
 */
final readonly class ShadeCard
{
    public function __construct(private Shades $records) {}

    public function cardsOf(array $ids): array
    {
        $known = array_filter($ids, $this->records->has(...));

        return array_combine($known, array_map(static fn (string $id): Card => new Card($id, "Shade {$id}"), $known));
    }

    public function events(): array
    {
        return [ShadeDrawn::class];
    }
}
