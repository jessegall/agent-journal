<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What a process printed since a page got its output, with the last characters from before, which say where it belongs.
 */
#[TypeScript]
final class ProcessAdditionData extends JournalData
{
    private const int CHARACTERS_BEFORE = 200;

    /**
     * @param  string  $text
     * @param  Option<string>  $after  none when the text takes the place of all that was there
     */
    public function __construct(public readonly string $text, public readonly Option $after = new None()) {}

    /**
     * What stands in the output that was not sent yet; none when that is nothing.
     *
     * @param  string  $printed  the last lines of the process as they are now
     * @param  Option<string>  $sent  the last lines as they were sent before
     * @return Option<self>
     */
    public static function of(string $printed, Option $sent = new None()): Option
    {
        foreach ($sent as $before) {
            $end = mb_substr($before, -self::CHARACTERS_BEFORE);
            $place = strrpos($printed, $end);

            if ($place !== false) {
                $text = substr($printed, $place + strlen($end));

                return Option::when(strlen($text) > 0, new self($text, new Some($end)));
            }
        }

        return new Some(new self($printed));
    }
}
