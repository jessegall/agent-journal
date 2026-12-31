<?php

declare(strict_types=1);

namespace Tests\Support\Extensions;

use App\Engine\Shell\Lines\Enums\LineOutcome;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Request;

/**
 * Stands in for the program in Rust that reads shell commands, which a walk over an extension does not have: it reads
 * each command as one it knows nothing about, and wraps none.
 */
final class StandInHookProgram
{
    /**
     * A client whose questions to the program the stand-in answers.
     */
    public static function client(): Factory
    {
        $client = new Factory();

        $client->fake(self::replyTo(...));

        return $client;
    }

    /**
     * The answer to one question.
     */
    private static function replyTo(Request $request): mixed
    {
        $wraps = str_ends_with($request->url(), '/wrap');
        $source = $request['command'];

        if ($wraps) {
            return Factory::response([
                'source' => $source,
                'segments' => [],
            ]);
        }

        return Factory::response([
            'source' => $source,
            'outcome' => LineOutcome::Unsupported->value,
            'segments' => [],
            'compoundRedirects' => [],
            'actions' => [],
            'isKnown' => false,
            'isReadOnly' => false,
            'changesFiles' => true,
            'changesFilesInContainer' => true,
            'isSingleCommand' => false,
            'hasTokens' => false,
            'unfilledTokens' => [],
        ]);
    }
}
