<?php

declare(strict_types=1);

namespace App\Engine\Domains;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Illuminate\Support\Str;

/**
 * Finds which line of the journal's own code sent the query that runs now.
 */
final readonly class QueryCaller
{
    /**
     * A file of the journal's own code, besides what sends, follows or only runs the queries of others for somebody.
     */
    private const string OWN_CODE = '#^(?:app/(?!Engine/(?:Domains|Options|RequestLog)/|Engine/Actors/CurrentActor\.php$)|domain/)#';

    /**
     * The file and line; none when a library asked by itself.
     *
     * @return Option<string>
     */
    public static function place(): Option
    {
        $folder = dirname(__DIR__, 3).'/';

        foreach (debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS) as $frame) {
            if (! isset($frame['file'], $frame['line'])) {
                continue;
            }

            $path = Str::chopStart($frame['file'], $folder);

            if (preg_match(self::OWN_CODE, $path) === 1) {
                return new Some("{$path}:{$frame['line']}");
            }
        }

        return new None();
    }
}
