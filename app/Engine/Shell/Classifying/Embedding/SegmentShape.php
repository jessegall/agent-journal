<?php

declare(strict_types=1);

namespace App\Engine\Shell\Classifying\Embedding;

use App\Engine\Options\Option;
use App\Engine\Parsing\MatchRemover;
use App\Engine\Shell\Parsing\Dto\Argument;
use App\Engine\Shell\Parsing\Dto\CommandSegment;
use App\Engine\Shell\Parsing\Enums\ShellDialect;
use App\Engine\Shell\Parsing\ShellLineReader;

/**
 * Writes a segment's shape: its program, then each argument as itself when it is an option or a plain word, and as
 * its type (path, text, number, dynamic) otherwise. Segments of the same shape take the same actions.
 */
final readonly class SegmentShape
{
    /**
     * The path like.
     */
    private const string PATH_LIKE = '/\.[A-Za-z0-9]{1,5}$/';

    /**
     * A plain word: a letter, then at most 23 letters, digits or the marks programs use in names.
     */
    private const string PLAIN_WORD = '/^[A-Za-z][A-Za-z0-9._:+-]{0,23}$/';

    /**
     * The most digits a plain word holds; one with more is a value such as a key or an id.
     */
    private const int WORD_DIGIT_LIMIT = 4;

    public function __construct(private ShellLineReader $reader) {}

    /**
     * The shape of the first segment of a command, its program as written; the command itself when it runs no
     * program the line writes out.
     */
    public function ofCommand(string $command): string
    {
        $segments = $this->reader->read($command, ShellDialect::Bash)->segments;

        if ($segments === []) {
            return $command;
        }

        $name = $segments[0]->programName()->filterNot(self::isBlank(...));

        if ($name->isEmpty()) {
            return $command;
        }

        return $this->of($segments[0], basename($name->get()));
    }

    /**
     * The shape of the segment run by this program.
     */
    public function of(CommandSegment $segment, string $program): string
    {
        $elements = [$program];

        foreach ($segment->arguments as $argument) {
            $elements[] = $this->typeOf($argument);
        }

        return implode(' ', $elements);
    }

    /**
     * How an argument stands in a shape.
     */
    private function typeOf(Argument $argument): string
    {
        $literal = $argument->literal();

        if ($literal->isEmpty()) {
            return '<dynamic>';
        }

        return $this->typeOfText($literal->get(), $argument->isQuoted());
    }

    /**
     * How a written argument stands in a shape: an option by its name, a number, a path, a text or the word itself.
     */
    private function typeOfText(string $text, bool $isQuoted): string
    {
        if (str_starts_with($text, '-')) {
            return $this->optionNameOf($text);
        }

        if (ctype_digit($text)) {
            return '<number>';
        }

        $isPath = str_contains($text, '/') || preg_match(self::PATH_LIKE, $text) === 1;

        if ($isPath) {
            return '<path>';
        }

        $isText = $isQuoted || str_contains($text, ' ');

        if ($isText) {
            return '<text>';
        }

        if ($this->isPlainWord($text)) {
            return $text;
        }

        return '<value>';
    }

    /**
     * An option's name: before its equals sign, and only its letter when a value is glued to it, as in -Isrc/lib.
     */
    private function optionNameOf(string $option): string
    {
        $name = explode('=', $option)[0];
        $letters = ltrim($name, '-');

        if ($this->isPlainWord($letters)) {
            return $name;
        }

        return substr($name, 0, 2);
    }

    /**
     * Whether a written argument is a plain word, such as a subcommand, and not a value such as a key or an id.
     */
    private function isPlainWord(string $text): bool
    {
        $digits = strlen(MatchRemover::remove('/\D/', $text));

        return preg_match(self::PLAIN_WORD, $text) === 1 && $digits <= self::WORD_DIGIT_LIMIT;
    }

    /**
     * Whether a program name is empty.
     */
    private static function isBlank(string $name): bool
    {
        return Option::fromValue($name)->isEmpty();
    }
}
