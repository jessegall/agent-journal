<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Parsing\MatchRemover;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One line of a container's log: when it was written, when the log says so, and its text.
 */
#[TypeScript]
final class LogLineData extends JournalData
{
    /**
     * A terminal colour code a service may print, such as the colour of a log level.
     */
    private const string COLOUR_CODE = '/\e\[[0-9;]*[A-Za-z]/';

    /**
     * @param  Option<string>  $time
     * @param  string  $text
     */
    public function __construct(
        public readonly Option $time,
        public readonly string $text,
    ) {}

    /**
     * The line as a service printed it, split into the time Docker put before it and its text, without colour codes.
     */
    public static function fromPrinted(string $printed): self
    {
        $line = MatchRemover::remove(self::COLOUR_CODE, $printed);
        $fields = explode(' ', $line, 2);
        $hasTime = count($fields) === 2 && preg_match('/^\d{4}-\d{2}-\d{2}T/', $fields[0]) === 1;

        if (! $hasTime) {
            return new self(new None(), $line);
        }

        return new self(Option::fromValue($fields[0]), $fields[1]);
    }
}
