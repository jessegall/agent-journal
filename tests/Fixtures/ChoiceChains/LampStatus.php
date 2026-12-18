<?php

declare(strict_types=1);

namespace Tests\Fixtures\ChoiceChains;

/**
 * The status of a lamp.
 */
enum LampStatus: string
{
    case Broken = 'broken';
    case Lit = 'lit';
    case Dark = 'dark';

    /**
     * Whether it is the other status.
     */
    public function is(self $other): bool
    {
        return $this === $other;
    }

    /**
     * Whether the lamp is broken.
     */
    public function isBroken(): bool
    {
        return $this === self::Broken;
    }

    /**
     * Whether the lamp is lit.
     */
    public function isLit(): bool
    {
        return $this === self::Lit;
    }
}
