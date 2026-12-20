<?php

declare(strict_types=1);

namespace Domain\Scripts\Language;

use Domain\Scripts\Attributes\Keyword;
use Domain\Scripts\Keywords\UseKeyword;

/**
 * An edit that puts a problem of a script right with one press: the words on its button, where it stands and the text
 * it writes there in place of what it covers.
 */
final readonly class ScriptFix
{
    /**
     * @param  string  $label  the words on the button, such as Add it
     * @param  int  $line  the line the edit starts on, from 1
     * @param  int  $column  the column the edit starts at, from 1; 0 for the end of the line
     * @param  int  $length  how many characters the edit takes away; none to only write
     * @param  string  $text  what the edit writes
     */
    public function __construct(
        public string $label,
        public int $line,
        public int $column,
        public int $length,
        public string $text,
    ) {}

    /**
     * A USE for the group, written on the first line.
     */
    public static function addUse(string $group): self
    {
        $line = implode(' ', [Keyword::of(UseKeyword::class)->words, $group]);

        return new self(__('scripts.language.fix.add_it'), 1, 1, 0, $line."\n");
    }

    /**
     * Words written at the end of the line; column 0 stands for the end of the line.
     */
    public static function writeAtLineEnd(int $line, string $text): self
    {
        return new self(__('scripts.language.fix.write_it'), $line, 0, 0, $text);
    }

    /**
     * The whole script written in its order.
     */
    public static function format(string $source): self
    {
        return new self(__('scripts.language.fix.format'), 1, 1, mb_strlen($source), ScriptFormatter::format($source));
    }
}
