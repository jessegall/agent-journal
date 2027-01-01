<?php

declare(strict_types=1);

namespace Domain\Toolkits\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

/**
 * Finds what a block of Dockerfile lines of an agent may not hold: its lines only add to the image they are run on.
 */
final readonly class DockerfileLines
{
    /**
     * The instructions that take another image, run later or say how the image starts.
     */
    private const array REFUSED = ['FROM', 'ONBUILD', 'ENTRYPOINT', 'HEALTHCHECK'];

    /**
     * The start of the labels the journal keeps for itself.
     */
    private const string OWN_LABELS = 'journal.';

    /**
     * The end of a line that goes on in the next one, which a second backslash before it takes back.
     */
    private const string GOES_ON = '/(?<!\\\\)\\\\\s*$/';

    /**
     * Anything but a plain ASCII sign, a line end or a tab.
     */
    private const string NOT_PLAIN = '/[^\t\n\r\x20-\x7E]/';

    /**
     * What is named for lines that hold such a sign.
     */
    private const string NOT_PLAIN_NAME = 'non-ASCII characters';

    /**
     * Whether the lines hold a sign that is no plain ASCII, which can look like another one.
     */
    public static function holdsOtherSigns(string $lines): bool
    {
        return preg_match(self::NOT_PLAIN, $lines) === 1;
    }

    /**
     * The first instruction of the lines that is refused, also one a line break splits; none when all may run. A block
     * that ends in a line that goes on would run into what comes after it, so that counts as one too.
     *
     * @param  string  $lines
     * @return Option<string>
     */
    public static function refusedIn(string $lines): Option
    {
        if (self::holdsOtherSigns($lines)) {
            return new Some(self::NOT_PLAIN_NAME);
        }

        $parts = [];

        foreach (explode("\n", str_replace("\r", "\n", $lines)) as $line) {
            $isComment = str_starts_with(ltrim($line), '#');

            if ($isComment || blank($line)) {
                continue;
            }

            // Each line is also judged by itself, as whether it goes on the one before can be read in more than one way.
            $alone = self::refusedInstruction($line);

            if ($alone->isDefined()) {
                return $alone;
            }

            if (preg_match(self::GOES_ON, $line) === 1) {
                $parts[] = Str::beforeLast($line, '\\');

                continue;
            }

            $parts[] = $line;

            $refused = self::refusedInstruction(implode($parts));
            $parts = [];

            if ($refused->isDefined()) {
                return $refused;
            }
        }

        if ($parts !== []) {
            return new Some('\\');
        }

        return new None();
    }

    /**
     * The name of the instruction when it is refused.
     *
     * @param  string  $instruction
     * @return Option<string>
     */
    private static function refusedInstruction(string $instruction): Option
    {
        $words = preg_split('/[\s\p{Z}\p{C}]+/u', $instruction, 2, PREG_SPLIT_NO_EMPTY);

        // Lines that cannot be read as text are refused as they stand.
        if ($words === false) {
            return new Some('\\');
        }

        $name = Str::upper(Arr::first($words, default: $instruction));

        if (in_array($name, self::REFUSED, true)) {
            return new Some($name);
        }

        if ($name === 'LABEL' && self::namesOwnLabel(Arr::last($words))) {
            return new Some('LABEL '.self::OWN_LABELS);
        }

        return new None();
    }

    /**
     * Whether the label may be one of the journal's: it names one, or a variable decides its name.
     */
    private static function namesOwnLabel(string $labels): bool
    {
        $plain = Str::lower(Str::remove(['"', "'", '\\'], $labels));

        return str_contains($plain, self::OWN_LABELS) || str_contains($plain, '$');
    }
}
