<?php

declare(strict_types=1);

namespace App\Deprecated\Models\Support;

use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Models\Support\Exceptions\HandlerStartedQuery;
use App\Engine\Reflection\Reflector;
use Illuminate\Database\Eloquent\Model;
use PhpOption\None;
use PhpOption\Option;

/**
 * Refuses a command handler that starts a query on a model itself (Model::query() or a static call such as
 * Model::where()). A read through a resolver or a relationship of a held record passes.
 *
 * @deprecated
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
    public function validate(Model $model): void
    {
        if (! $this->isEnabled()) {
            return;
        }

        $calls = debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, self::DEPTH);
        $caller = self::queryCallerOf($calls);

        self::assertAllowed($caller, $model);
    }

    /**
     * The class that started the query: the caller of the first call that starts one; none when no call did, or PHP
     * made it.
     *
     * @param  list<array<string, mixed>>  $calls
     * @return Option<class-string>
     */
    private static function queryCallerOf(array $calls): Option
    {
        foreach ($calls as $position => $call) {
            $callerPosition = $position + 1;

            if (self::hasQueryCaller($call, $callerPosition, $calls)) {
                return Option::fromArraysValue($calls[$callerPosition], 'class');
            }
        }

        return None::create();
    }

    /**
     * @param  Option<class-string>  $caller
     *
     * @throws HandlerStartedQuery when a class that may start no query started this one
     */
    private static function assertAllowed(Option $caller, Model $model): void
    {
        $refused = $caller->filter(self::refuses(...));

        if ($refused->isDefined()) {
            throw HandlerStartedQuery::on($refused->get(), $model::class);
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

    private function isEnabled(): bool
    {
        return (bool) ($this->isEnabled);
    }

    /**
     * @param  array<array-key, mixed>  $call
     * @param  array<array-key, mixed>  $calls
     */
    private static function hasQueryCaller(array $call, int $position, array $calls): bool
    {
        return self::startsQuery($call) && array_key_exists($position, $calls);
    }
}
