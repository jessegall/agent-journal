<?php

declare(strict_types=1);

namespace Tests\Fixtures\ForeignMakers\Domain\Lamps\Models;

/**
 * A lamp.
 */
final class Lamp
{
    public function __construct(public readonly string $id) {}

    /**
     * A new lamp.
     */
    public static function create(string $id): self
    {
        return new self($id);
    }

    /**
     * The lamp's id, which is no maker.
     */
    public static function idOf(self $lamp): string
    {
        return $lamp->id;
    }

    /**
     * The lamp's reference as text, which no object of the domain holds.
     */
    public static function ofText(string $id): string
    {
        return 'lamp:'.$id;
    }
}
