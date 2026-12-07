<?php

declare(strict_types=1);

namespace App\Support\Eloquent;

use App\Bus\Contracts\CommandHandler;
use App\Support\Eloquent\Exceptions\HandlerStartedQuery;
use App\Support\Reflection\Reflector;
use Illuminate\Database\Eloquent\Model;

/**
 * Refuses a command handler that starts a query on a model itself (Model::query() or a static call such as
 * Model::where()). A read through a resolver or a relationship of a held record passes.
 */
final readonly class HandlerQueryGuard
{
    /**
     * How far up the calls a query's start is looked for.
     */
    private const int DEPTH = 14;

    private const array STARTERS = [
        'query',
        '__callStatic',
    ];

    public function __construct(private bool $isEnabled) {}

    /**
     * @throws HandlerStartedQuery
     */
    public function check(Model $model): void
    {
        if (! $this->isEnabled) {
            return;
        }

        $calls = debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, self::DEPTH);

        foreach ($calls as $position => $call) {
            if (! self::startsQuery($call)) {
                continue;
            }

            $caller = $calls[$position + 1]['class'] ?? null;

            if ($caller !== null && self::refuses($caller)) {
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
        $isModel = isset($call['class']) && $call['class'] === Model::class;

        return $isModel && in_array($call['function'], self::STARTERS, true);
    }

    /**
     * @phpstan-assert-if-true class-string<CommandHandler> $caller
     */
    private static function refuses(string $caller): bool
    {
        return Reflector::extendsType($caller, CommandHandler::class);
    }
}
