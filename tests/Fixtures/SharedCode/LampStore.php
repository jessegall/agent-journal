<?php

declare(strict_types=1);

namespace Tests\Fixtures\SharedCode;

/**
 * Finds one of what it holds.
 */
final readonly class LampStore
{
    public function __construct(private Lamps $lamps, private Clock $clock) {}

    public function litSince(int $seconds): array
    {
        $since = $this->clock->now()->subSeconds($seconds);
        $lit = [];

        while ($lamp = $this->lamps->next()) {
            $lit[] = match (true) {
                $lamp->litAt > $since => $lamp->name,
                default => throw new LampRefused($lamp->name),
            };
        }

        return $lit;
    }

    public function heaviest(array $items): object|null
    {
        $found = null;

        foreach ($items as $item) {
            if ($item->isHidden() || $item->weight === 0) {
                continue;
            }

            if ($found === null || $item->weight > $found->weight) {
                $found = $item;
            }
        }

        return $found?->copy(static fn (int $size): int => $size * 2);
    }
}
