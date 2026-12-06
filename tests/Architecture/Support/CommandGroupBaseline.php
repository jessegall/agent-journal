<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use JsonException;

/**
 * The commands that do not yet implement their subject's command group or, carrying a projectId, ProjectCommand: a
 * list that only shrinks as each command takes its interface, until it is empty.
 */
final class CommandGroupBaseline
{
    public const string FILE = __DIR__.'/command-group-baseline.json';

    /**
     * @return list<string>
     *
     * @throws JsonException
     */
    public static function remaining(): array
    {
        return self::decoded((string) file_get_contents(self::FILE));
    }

    /**
     * @return list<string>
     *
     * @throws JsonException
     */
    public static function decoded(string $json): array
    {
        /** @var list<string> $baseline */
        $baseline = json_decode($json, true, flags: JSON_THROW_ON_ERROR);

        return $baseline;
    }
}
