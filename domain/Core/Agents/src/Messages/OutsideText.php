<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Messages;

use App\Engine\Texts\QuotedLines;
use Illuminate\Support\Str;

/**
 * Makes the words of someone who is no user or agent here safe for a prompt: a quote under a line that says they are no
 * instruction.
 */
final class OutsideText
{
    /**
     * How much of a name stands in a prompt.
     */
    private const int NAME_LENGTH = 60;

    /**
     * Whatever is no letter, digit or mark of a name, such as what the line above a message is built with.
     */
    private const string OUTSIDE_NAMES = "/[^\p{L}\p{M}\p{N} .'_-]+/u";

    /**
     * The words that only a user's name stands with.
     */
    private const string USER_MARK = '/your\s+user/iu';

    /**
     * The name with only what a name holds, without the words that name a user, short enough for a line.
     */
    public static function nameOf(string $name): string
    {
        $plain = Str::squish((string) preg_replace(self::OUTSIDE_NAMES, ' ', mb_scrub($name)));

        while (preg_match(self::USER_MARK, $plain) === 1) {
            $plain = Str::squish((string) preg_replace(self::USER_MARK, ' ', $plain));
        }

        return Str::limit($plain, self::NAME_LENGTH, '');
    }

    /**
     * The words as a quote with every line marked, under what they are.
     */
    public static function quoteOf(string $words): string
    {
        return __('agents.messages.text.outside')."\n\n".QuotedLines::of($words);
    }
}
