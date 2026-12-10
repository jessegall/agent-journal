<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\HandlerStaticMethods;

final class PlainFormatter
{
    public function format(string $title): string
    {
        return self::trimmed($title);
    }

    private static function trimmed(string $title): string
    {
        return trim($title);
    }
}
