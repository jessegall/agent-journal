<?php

declare(strict_types=1);

namespace Tests\Fixtures\NamesUsed;

use DateTimeImmutable;

final class Uses
{
    public function make(): DateTimeImmutable
    {
        return new DateTimeImmutable();
    }
}
