<?php

declare(strict_types=1);

namespace App\Engine\Help;

use App\Engine\Options\Option;

/**
 * What a help file says of itself between two lines of dashes above its text, one word and its value on each line.
 */
final readonly class HelpFrontMatter
{
    /**
     * The word for the position of the page: the lowest comes first, and a subject stands where its first page does.
     */
    public const string POSITION = 'position';

    /**
     * The word for another name of the subject than its folder gives.
     */
    public const string SUBJECT = 'subject';

    /**
     * The word for another icon of the subject than its folder gives.
     */
    public const string ICON = 'icon';

    private const string BLOCK = '/\A---\n(.*?)\n---\n+/s';

    /**
     * @param  array<string, string>  $values
     * @param  string  $body  the text below it
     */
    private function __construct(private array $values, public string $body) {}

    /**
     * What stands above the text of the file; nothing for a file that opens with its text.
     */
    public static function of(string $text): self
    {
        if (preg_match(self::BLOCK, $text, $found) !== 1) {
            return new self([], $text);
        }

        $values = [];

        foreach (explode("\n", $found[1]) as $line) {
            $segments = explode(':', $line, 2);

            $values[trim($segments[0])] = trim($segments[1] ?? '');
        }

        return new self($values, substr($text, strlen($found[0])));
    }

    /**
     * The value of the word; none when the file does not say it.
     *
     * @param  string  $word
     * @return Option<string>
     */
    public function valueOf(string $word): Option
    {
        return Option::fromArraysValue($this->values, $word)->filter(static fn (string $value): bool => $value !== '');
    }
}
