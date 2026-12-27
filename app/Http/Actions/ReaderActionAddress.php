<?php

declare(strict_types=1);

namespace App\Http\Actions;

use App\Engine\Bus\Command;
use BackedEnum;

/**
 * The address a page's action form posts to: the command it runs, the record it is on, and the values the action fixes.
 * It names no host, as a live message is made in the request of an agent, which reaches the journal by another name.
 */
final readonly class ReaderActionAddress
{
    /**
     * The value that runs a command without a notice on the page it goes back to.
     */
    public const array QUIET = ['notice' => 'none'];

    /**
     * The value that keeps the user on the page they were on, where a command would open the page of its record.
     */
    public const array STAYING = ['then' => 'stay'];

    /**
     * The name of the route that runs a command by its name.
     */
    public const string ROUTE = 'actions.run';

    /**
     * The address that runs the command on the record, with the values the action sets itself.
     *
     * @param  class-string<Command>  $command
     * @param  string  $record
     * @param  array<string, string|int|bool|BackedEnum|array<string, string|int>|list<string>>  $values
     * @return string
     */
    public static function of(string $command, string $record, array $values = []): string
    {
        $name = class_basename($command);

        return route(self::ROUTE, [
            'command' => $name,
            'target' => $record,
            ...$values,
        ], absolute: false);
    }

    /**
     * The address that runs a command on no record, such as making a new one.
     *
     * @param  class-string<Command>  $command
     * @param  array<string, string|int|BackedEnum|list<string>>  $values
     * @return string
     */
    public static function withoutRecord(string $command, array $values = []): string
    {
        $name = class_basename($command);

        return route(self::ROUTE, [
            'command' => $name,
            ...$values,
        ], absolute: false);
    }
}
