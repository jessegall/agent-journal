<?php

declare(strict_types=1);

namespace App\Bus;

use App\Bus\Dtos\TrustedChild;
use App\Bus\Dtos\TrustedChildEdge;
use App\Bus\Exceptions\TrustedChildInvalid;
use App\Support\CommandRegistry;

/**
 * The audited edges a producer's child runs through as the journal itself, checked when they are read at boot: each
 * pair once, each child a registered command under the entry its edge declares.
 */
final readonly class TrustedChildren
{
    /**
     * @param  array<string, TrustedChildEdge>  $edges  keyed by producer method and child class
     */
    private function __construct(private array $edges) {}

    /**
     * @param  list<TrustedChildEdge>  $edges
     *
     * @throws TrustedChildInvalid
     */
    public static function checked(array $edges, CommandRegistry $commands): self
    {
        $keyed = [];

        foreach ($edges as $edge) {
            if (self::hasDuplicateEdge($edge, $keyed)) {
                throw TrustedChildInvalid::repeated($edge->handler, $edge->child);
            }

            if (! $commands->has($edge->child)) {
                throw TrustedChildInvalid::unknownChild($edge->handler, $edge->child);
            }

            $registered = $commands->entryOf($edge->child);

            if (self::hasDifferentRegisteredEntry($registered, $edge)) {
                throw TrustedChildInvalid::entryDiffers($edge->child, $edge->trusted->entry, $registered);
            }

            $keyed[$edge->key()] = $edge;
        }

        return new self($keyed);
    }

    /**
     * The trusted entry the producer's child of this class runs from; none for a child with no audited edge.
     */
    public function of(string $builder, string $child): TrustedChild|null
    {
        return ($this->edges[TrustedChildEdge::keyOf($builder, $child)] ?? null)?->trusted;
    }

    private static function hasDifferentRegisteredEntry(
        \App\Bus\Enums\CommandEntry $registered,
        \App\Bus\Dtos\TrustedChildEdge $edge,
    ): bool
    {
        return $registered !== $edge->trusted->entry;
    }

    /** @param  array<array-key, mixed>  $keyed */
    private static function hasDuplicateEdge(\App\Bus\Dtos\TrustedChildEdge $edge, array $keyed): bool
    {
        return array_key_exists($edge->key(), $keyed);
    }
}
