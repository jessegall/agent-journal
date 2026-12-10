<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\Moving;

/**
 * Holds a Bulb: names it bare in code, in this comment and as text.
 */
final class Socket
{
    public const string PART = 'Tests\Fixtures\RefactorTools\Moving\Bulb';

    public function isOpen(): bool
    {
        return true;
    }

    public function hold(Bulb $bulb): bool
    {
        return $bulb->fits($this);
    }
}
