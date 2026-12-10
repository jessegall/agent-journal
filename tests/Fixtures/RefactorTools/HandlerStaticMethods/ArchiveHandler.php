<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\HandlerStaticMethods;

final class ArchiveHandler implements CommandHandler
{
    public function handle(string $title): string
    {
        return implode(',', array_map(static fn (string $part): string => self::titleOf($part), [$title]));
    }

    private static function titleOf(string $title): string
    {
        return trim($title);
    }
}
