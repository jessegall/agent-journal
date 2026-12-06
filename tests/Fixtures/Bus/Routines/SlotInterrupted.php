<?php

declare(strict_types=1);

namespace Tests\Fixtures\Bus\Routines;

use RuntimeException;

final class SlotInterrupted extends RuntimeException
{
    public static function beforeDescription(): self
    {
        return new self('The worker stopped before recording the slot description intent.');
    }
}
