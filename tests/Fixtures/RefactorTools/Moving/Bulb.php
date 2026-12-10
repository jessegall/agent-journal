<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\Moving;

/**
 * A part the class move fixture moves into a folder of its own, beside the Socket it stays next to.
 */
final class Bulb
{
    public function fits(Socket $socket): bool
    {
        return $socket->isOpen();
    }
}
