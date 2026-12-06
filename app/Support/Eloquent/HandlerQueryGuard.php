<?php

declare(strict_types=1);

namespace App\Support\Eloquent;

use App\Bus\Attributes\QueriesModelDirectly;
use App\Bus\Contracts\CommandHandler;
use App\Support\Eloquent\Exceptions\HandlerStartedQuery;
use App\Support\Reflection\Reflector;
use Illuminate\Database\Eloquent\Model;

/**
 * In development and in tests, refuses a command handler that starts a query on a model itself (Model::query() or a
 * static call such as Model::where()). A read through a resolver or a relationship of a held record passes.
 */
final class HandlerQueryGuard
{
    /**
     * How far up the calls a query's start is looked for.
     */
    private const int DEPTH = 14;

    private const array STARTERS = [
        'query',
        '__callStatic',
    ];

    private static bool $isEnabled = false;

    public static function enable(): void
    {
        self::$isEnabled = true;
    }

    /**
     * @throws HandlerStartedQuery
     */
    public static function check(Model $model): void
    {
        if (! self::$isEnabled) {
            return;
        }

        $calls = debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, self::DEPTH);

        foreach ($calls as $position => $call) {
            if (! self::startsQuery($call)) {
                continue;
            }

            $caller = $calls[$position + 1]['class'] ?? '';

            if (self::refuses($caller)) {
                throw HandlerStartedQuery::on($caller, $model::class);
            }

            return;
        }
    }

    /**
     * @param  array<string, mixed>  $call
     */
    private static function startsQuery(array $call): bool
    {
        return ($call['class'] ?? '') === Model::class && in_array($call['function'], self::STARTERS, true);
    }

    /**
     * @phpstan-assert-if-true class-string<CommandHandler> $caller
     */
    private static function refuses(string $caller): bool
    {
        if (! is_subclass_of($caller, CommandHandler::class)) {
            return false;
        }

        return Reflector::of($caller)->attributes(QueriesModelDirectly::class)->first()->isEmpty();
    }
}
