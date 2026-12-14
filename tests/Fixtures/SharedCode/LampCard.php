<?php

declare(strict_types=1);

namespace Tests\Fixtures\SharedCode;

/**
 * The card of a lamp.
 */
final readonly class LampCard
{
    public function __construct(private Lamps $records) {}

    public function cardsOf(array $ids): array
    {
        $cards = [];

        foreach ($this->records->findMany($ids) as $record) {
            $cards[$record->id] = new Card($record->name, $record->status->label());
        }

        return $cards;
    }

    public function events(): array
    {
        return [LampLit::class];
    }
}
