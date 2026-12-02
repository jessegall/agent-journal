<?php

declare(strict_types=1);

namespace App\Bus\Data;

use App\Bus\Contracts\Command;
use Spatie\LaravelData\Dto;

/**
 * One audited pair: the producer method, the child command class it gives, and the trusted entry the child runs from.
 */
final class TrustedChildEdge extends Dto
{
    /**
     * @param  class-string<Command<mixed>>  $child
     */
    public function __construct(
        public readonly string $producer,
        public readonly string $child,
        public readonly TrustedChild $trusted,
    ) {}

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
