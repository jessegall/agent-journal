<?php

declare(strict_types=1);

namespace App\Engine\Shell\Classifying\Embedding;

use App\Engine\Shell\Parsing\Dtos\Argument;
use App\Engine\Shell\Parsing\Dtos\CommandSegment;

/**
 * Writes a segment's shape: its program, then each argument as itself when it is an option or a plain word, and as
 * its type (path, text, number, dynamic) otherwise. Segments of the same shape take the same actions.
 */
final readonly class SegmentShape
{
    private const string PATH_LIKE = '/\.[A-Za-z0-9]{1,5}$/';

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
            return explode('=', $text)[0];
        }

        if (ctype_digit($text)) {
            return '<number>';
        }

        $isPath = str_contains($text, '/') || preg_match(self::PATH_LIKE, $text) === 1;

        if ($isPath) {
            return '<path>';
        }

        return $isQuoted || str_contains($text, ' ') ? '<text>' : $text;
    }
}
