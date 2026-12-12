<?php

declare(strict_types=1);

namespace Tests\Fixtures\DriverKeys;

interface Driver
{
    public static function key(): string;
}

final class StreamDriver implements Driver
{
    public static function key(): string
    {
        return 'demo.stream';
    }
}
