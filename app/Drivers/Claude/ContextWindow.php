<?php

declare(strict_types=1);

namespace App\Drivers\Claude;

use App\Engine\Drivers\DriverStart;

/**
 * How many tokens a Claude model's context holds, handed to the agent image, whose context reader reports it beside
 * the tokens in use: a model named with [1m] holds a million, every other model two hundred thousand.
 */
final class ContextWindow
{
    public const string VARIABLE = 'JOURNAL_CONTEXT_WINDOW';

    private const int STANDARD_TOKENS = 200_000;

    private const int LONG_TOKENS = 1_000_000;

    private const string LONG_MARK = '[1m]';

    /**
     * The start with its model's context window in the program's environment.
     */
    public static function addTo(DriverStart $start): DriverStart
    {
        $tokens = str_ends_with($start->model, self::LONG_MARK) ? self::LONG_TOKENS : self::STANDARD_TOKENS;

        return $start->withEnvironment([self::VARIABLE => (string) $tokens]);
    }
}
