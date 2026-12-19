<?php

declare(strict_types=1);

namespace App\Http\Actions;

use App\Engine\Bus\Command;
use BackedEnum;

/**
 * The address a page's action form posts to: the command it runs, the record it is on, and the values the action fixes.
 */
final readonly class ReaderActionAddress
{
    /**
     * The address that runs the command on the record, with the values the action sets itself.
     *
     * @param  class-string<Command>  $command
     * @param  string  $record
     * @param  array<string, string|int|BackedEnum|array<string, string|int>>  $values
     * @return string
     */
    public static function of(string $command, string $record, array $values = []): string
    {
        $name = class_basename($command);

        return route('actions.run', [
            'command' => $name,
            'target' => $record,
            ...$values,
        ]);
    }

    /**
     * The address that runs a command on no record, such as writing a comment.
     *
     * @param  class-string<Command>  $command
     * @param  array<string, string|int|BackedEnum|list<string>>  $values
     * @return string
     */
    public static function withoutRecord(string $command, array $values = []): string
    {
        $name = class_basename($command);

        return route('actions.run', [
            'command' => $name,
            ...$values,
        ]);
    }
}
