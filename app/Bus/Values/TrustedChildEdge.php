<?php

declare(strict_types=1);

namespace App\Bus\Values;

use App\Bus\Contracts\Command;

/**
 * One audited pair: the producer method, the child command class it gives, and the trusted entry the child runs from.
 */
final readonly class TrustedChildEdge
{
    /**
     * @param  class-string<Command<mixed>>  $child
     */
    public function __construct(public string $producer, public string $child, public TrustedChild $trusted) {}

    /**
     * The edge's key: its producer method and its child class.
     */
    public function key(): string
    {
        return self::keyOf($this->producer, $this->child);
    }

    public static function keyOf(string $producer, string $child): string
    {
        return "{$producer}>{$child}";
    }
}
