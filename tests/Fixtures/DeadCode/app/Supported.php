<?php

declare(strict_types=1);

namespace App;

final class Supported
{
    public function seededMethod(): int
    {
        return 2;
    }

    public function testedMethod(): int
    {
        return 1;
    }
}

function testedFunction(): int
{
    return 1;
}
