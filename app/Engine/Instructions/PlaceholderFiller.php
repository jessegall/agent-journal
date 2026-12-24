<?php

declare(strict_types=1);

namespace App\Engine\Instructions;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Instructions\Contracts\InstructionPlaceholder;
use App\Engine\Instructions\Exceptions\InstructionRefused;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Parsing\MatchRemover;

/**
 * Fills the placeholders of a text for an actor: a line whose placeholder has no value goes, and a word nobody fills is
 * refused. Text in a code block or a code span is left as it is.
 */
final readonly class PlaceholderFiller
{
    private const string CODE_BLOCK = '```';

    private const string PLACEHOLDER = '/\{\{\s*([a-z][a-z_]*(?:\.[a-z][a-z_]*)+)\s*\}\}/';

    private const string CODE_SPAN = '/`[^`]*`/';

    /**
     * The text with every placeholder filled.
     *
     * @param  string  $text
     * @param  Actor  $actor
     * @param  array<string, InstructionPlaceholder>  $placeholders
     * @return string
     */
    public function fill(string $text, Actor $actor, array $placeholders): string
    {
        $kept = [];

        foreach (self::linesOf($text) as [$line, $isCode]) {
            $filled = $this->lineFor($line, $isCode, $actor, $placeholders);

            if ($filled->isDefined()) {
                $kept[] = $filled->get();
            }
        }

        return implode("\n", $kept);
    }

    /**
     * The text without the lines that hold a placeholder; code is left alone.
     */
    public function withoutPlaceholders(string $text): string
    {
        return $this->withoutUnknown($text, []);
    }

    /**
     * The text without the lines that hold a placeholder outside the known keys; code is left alone.
     *
     * @param  string  $text
     * @param  list<string>  $known
     * @return string
     */
    public function withoutUnknown(string $text, array $known): string
    {
        $kept = [];

        foreach (self::linesOf($text) as [$line, $isCode]) {
            $found = self::placeholdersIn($line, $isCode);

            if (array_diff($found, $known) === []) {
                $kept[] = $line;
            }
        }

        return implode("\n", $kept);
    }

    /**
     * Refuses a text with a placeholder outside the known keys; code is left alone.
     *
     * @param  string  $text
     * @param  list<string>  $known
     */
    public function assertKnown(string $text, array $known): void
    {
        foreach (self::linesOf($text) as [$line, $isCode]) {
            $found = self::placeholdersIn($line, $isCode);
            $unknown = array_diff($found, $known);

            if ($unknown !== []) {
                throw InstructionRefused::unknownPlaceholder(reset($unknown), $known);
            }
        }
    }

    /**
     * Each line of the text with whether it stands in a code block.
     *
     * @param  string  $text
     * @return list<array{string, bool}>
     */
    private static function linesOf(string $text): array
    {
        $lines = [];
        $isInCodeBlock = false;

        foreach (explode("\n", $text) as $line) {
            $trimmed = ltrim($line);

            if (str_starts_with($trimmed, self::CODE_BLOCK)) {
                $isInCodeBlock = ! $isInCodeBlock;
            }

            $lines[] = [$line, $isInCodeBlock];
        }

        return $lines;
    }

    /**
     * The keys of the placeholders a line holds outside code; none for a line of a code block.
     *
     * @param  string  $line
     * @param  bool  $isCode
     * @return list<string>
     */
    private static function placeholdersIn(string $line, bool $isCode): array
    {
        if ($isCode) {
            return [];
        }

        $outsideCode = MatchRemover::remove(self::CODE_SPAN, $line);

        preg_match_all(self::PLACEHOLDER, $outsideCode, $found);

        return array_values(array_unique($found[1]));
    }

    /**
     * The line as it stands in code, or filled outside it; null when a placeholder has no value for the actor.
     *
     * @param  string  $line
     * @param  bool  $isCode
     * @param  Actor  $actor
     * @param  array<string, InstructionPlaceholder>  $placeholders
     * @return Option<string>
     */
    private function lineFor(string $line, bool $isCode, Actor $actor, array $placeholders): Option
    {
        if ($isCode) {
            return new Some($line);
        }

        return $this->filledLine($line, $actor, $placeholders);
    }

    /**
     * The line with its placeholders filled; null when one of them has no value for the actor.
     *
     * @param  string  $line
     * @param  Actor  $actor
     * @param  array<string, InstructionPlaceholder>  $placeholders
     * @return Option<string>
     */
    private function filledLine(string $line, Actor $actor, array $placeholders): Option
    {
        $filled = $line;

        foreach (self::placeholdersIn($line, false) as $key) {
            $placeholder = $placeholders[$key] ?? throw InstructionRefused::unknownPlaceholder(
                $key,
                array_keys($placeholders),
            );

            $value = $placeholder->valueFor($actor);

            if ($value->isEmpty()) {
                return new None();
            }

            $filled = (string) preg_replace('/\{\{\s*'.preg_quote($key, '/').'\s*\}\}/', $value->get(), $filled);
        }

        return new Some($filled);
    }
}
