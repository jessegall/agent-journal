<?php

declare(strict_types=1);

namespace Domain\Artifacts\System;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Parsing\MatchRemover;
use App\Http\Support\SafeMarkdown;

/**
 * Reads the README of a component or a design system as its first sentence and its titled sections.
 */
final readonly class SystemReadme
{
    private const string HEADING = '/\A#{1,6}\s+/';

    private const string SECTION = '/\A##\s+(.+)\z/';

    private const string FENCE = '/\A\s*(```|~~~)/';

    private const string TABLE_ROW = '/\A\s*\|/';

    private const string ONLY_LINK = '/\A\s*!?\[[^\]]*\]\([^)]*\)/';

    private const int SENTENCE_LIMIT = 200;

    /**
     * The first sentence of the first paragraph that says something; none when there is none. A paragraph that is only a
     * link says nothing about the whole.
     *
     * @param  string  $markdown
     * @return Option<string>
     */
    public function summaryOf(string $markdown): Option
    {
        $paragraphs = preg_split('/\n\s*\n/', $markdown) ?: [];

        foreach ($paragraphs as $paragraph) {
            $text = trim($paragraph);

            if (Option::fromValue($text)->isEmpty() || preg_match(self::HEADING, $text) === 1 || $this->isMarkup($text)) {
                continue;
            }

            $plain = SafeMarkdown::plainTextOf($text);
            $rest = trim(MatchRemover::remove(self::ONLY_LINK, $text), " \t\n:.");

            if (Option::fromValue($plain)->isEmpty() || Option::fromValue($rest)->isEmpty()) {
                continue;
            }

            preg_match('/\A.*?[.!?](?=\s|\z)/u', $plain, $found);

            return Option::fromValue(mb_substr($found[0] ?? $plain, 0, self::SENTENCE_LIMIT));
        }

        return new None();
    }

    /**
     * Each section under a second-level heading, with how many rows its table has when it is a table.
     *
     * @param  string  $markdown
     * @return list<array{title: string, text: string, rows: int}>
     */
    public function sectionsOf(string $markdown): array
    {
        $sections = [];
        $isFenced = false;

        foreach (explode("\n", $markdown) as $line) {
            if (preg_match(self::FENCE, $line) === 1) {
                $isFenced = ! $isFenced;
            }

            if (! $isFenced && preg_match(self::SECTION, rtrim($line), $found) === 1) {
                $sections[] = [
                    'title' => trim($found[1], " \t*`"),
                    'lines' => [],
                    'rows' => 0,
                ];

                continue;
            }

            if ($sections === []) {
                continue;
            }

            $last = array_key_last($sections);

            $sections[$last]['lines'][] = $line."\n";

            if (! $isFenced && preg_match(self::TABLE_ROW, $line) === 1) {
                $sections[$last]['rows']++;
            }
        }

        return array_map(self::sectionFrom(...), $sections);
    }

    /**
     * The section with its text whole and the rows of its table without the head and the line under it.
     *
     * @param  array{title: string, lines: list<string>, rows: int}  $section
     * @return array{title: string, text: string, rows: int}
     */
    private static function sectionFrom(array $section): array
    {
        return [
            'title' => $section['title'],
            'text' => implode($section['lines']),
            'rows' => max(0, $section['rows'] - 2),
        ];
    }

    /**
     * Whether the paragraph is a list, a table, code or a comment rather than words.
     */
    private function isMarkup(string $text): bool
    {
        return preg_match('/\A(\s*[-*+]\s|\s*\d+\.\s|\||```|~~~|<!--|>)/', $text) === 1;
    }
}
