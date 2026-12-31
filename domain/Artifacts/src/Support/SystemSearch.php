<?php

declare(strict_types=1);

namespace Domain\Artifacts\Support;

use Domain\Artifacts\Data\SystemPartData;
use Domain\Artifacts\Data\SystemRuleData;
use Illuminate\Support\Str;

/**
 * Ranks what a design system holds against the words an agent looks for, in any language.
 */
final readonly class SystemSearch
{
    /**
     * The most components, rules and values one answer gives of each.
     */
    public const int RESULT_LIMIT = 20;

    private const int NAME_WEIGHT = 10;

    private const int CLASS_WEIGHT = 5;

    private const int SUMMARY_WEIGHT = 3;

    private const int LEAD_WEIGHT = 1;

    /**
     * What a component named by all the words scores on top.
     */
    private const int WHOLE_NAME = 100;

    /**
     * The shortest word that also finds the words that begin with it.
     */
    private const int STEM_LENGTH = 3;

    /**
     * Scripts that write words without space between them.
     */
    private const string UNSPACED = '/[\p{Han}\p{Hiragana}\p{Katakana}\p{Thai}]/u';

    /**
     * The components that hold any of the words, the best first.
     *
     * @param  list<SystemPartData>  $parts
     * @param  string  $words
     * @return list<SystemPartData>
     */
    public function parts(array $parts, string $words): array
    {
        $sought = $this->wordsOf($words);
        $fields = array_map($this->fieldsOf(...), $parts);
        $scores = $this->scores($fields, $sought);
        $whole = implode($sought);

        foreach ($parts as $at => $part) {
            if (isset($scores[$at]) && mb_strtolower($part->name) === $whole) {
                $scores[$at] += self::WHOLE_NAME;
            }
        }

        return $this->ranked($parts, $scores);
    }

    /**
     * The rules that hold any of the words, the best first, each with its heading before it.
     *
     * @param  list<SystemRuleData>  $rules
     * @param  string  $words
     * @return list<string>
     */
    public function rules(array $rules, string $words): array
    {
        $lines = array_map($this->lineOf(...), $rules);
        $fields = array_map(fn (string $line): array => [[self::LEAD_WEIGHT, $this->wordsOf($line)]], $lines);

        return $this->ranked($lines, $this->scores($fields, $this->wordsOf($words)));
    }

    /**
     * The values whose group or name holds any of the words, the best first, each under `group.name`.
     *
     * @param  array<string, mixed>  $values
     * @param  string  $words
     * @return list<array{string, mixed}>
     */
    public function values(array $values, string $words): array
    {
        $entries = [];
        $fields = [];

        foreach ($values as $group => $named) {
            foreach ((array) $named as $name => $value) {
                $entries[] = ["{$group}.{$name}", $value];

                // Both spellings, as the file format says color.
                $spellings = $group === 'color' ? [$group, 'colour'] : [$group];

                $fields[] = [
                    [self::NAME_WEIGHT, $this->wordsOf("{$name}")],
                    [self::CLASS_WEIGHT, $this->wordsOf(implode(' ', $spellings))],
                ];
            }
        }

        return $this->ranked($entries, $this->scores($fields, $this->wordsOf($words)));
    }

    /**
     * The rule with its heading before it.
     *
     * @param  SystemRuleData  $rule
     * @return string
     */
    private function lineOf(SystemRuleData $rule): string
    {
        return $rule->under
            ->map(static fn (string $heading): string => "{$heading}: {$rule->text}")
            ->getOrElse($rule->text);
    }

    /**
     * @param  SystemPartData  $part
     * @return list<array{int, list<string>}>
     */
    private function fieldsOf(SystemPartData $part): array
    {
        return [
            [self::NAME_WEIGHT, [...$this->wordsOf($part->name), mb_strtolower($part->name)]],
            [self::CLASS_WEIGHT, $this->wordsOf(implode(' ', $part->allClasses))],
            [self::SUMMARY_WEIGHT, $part->summary->map($this->wordsOf(...))->getOrElse([])],
            [self::LEAD_WEIGHT, $this->wordsOf($part->lead)],
        ];
    }

    /**
     * The words of a text in small letters, names written together taken apart.
     *
     * @param  string  $text
     * @return list<string>
     */
    private function wordsOf(string $text): array
    {
        $apart = Str::replaceMatches('/(\p{Ll})(\p{Lu})/u', '$1 $2', mb_scrub($text, 'UTF-8'));
        $words = preg_split('/[^\p{L}\p{M}\p{N}]+/u', mb_strtolower($apart), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        return array_values(array_unique(array_filter(
            $words,
            static fn (string $word): bool => mb_strlen($word) > 1 || preg_match(self::UNSPACED, $word) === 1,
        )));
    }

    /**
     * The score of each entry that holds a word: a word that few entries hold counts for more.
     *
     * @param  list<list<array{int, list<string>}>>  $entries
     * @param  list<string>  $sought
     * @return array<int, float>
     */
    private function scores(array $entries, array $sought): array
    {
        $scores = [];

        foreach ($sought as $word) {
            $found = [];

            foreach ($entries as $at => $fields) {
                $best = $this->bestIn($fields, $word);

                if ($best > 0) {
                    $found[$at] = $best;
                }
            }

            foreach ($found as $at => $best) {
                $scores[$at] = ($scores[$at] ?? 0) + $best * log(1 + count($entries) / count($found));
            }
        }

        return $scores;
    }

    /**
     * @param  list<array{int, list<string>}>  $fields
     * @param  string  $word
     * @return float
     */
    private function bestIn(array $fields, string $word): float
    {
        $best = 0.0;

        foreach ($fields as [$weight, $words]) {
            foreach ($words as $held) {
                $best = max($best, $weight * $this->likeness($word, $held));
            }
        }

        return $best;
    }

    /**
     * How alike two words are: 1 for the same, less when one only begins the other, 0 for neither.
     */
    private function likeness(string $sought, string $held): float
    {
        if ($sought === $held) {
            return 1.0;
        }

        $isStem = min(mb_strlen($sought), mb_strlen($held)) >= self::STEM_LENGTH
            && (str_starts_with($held, $sought) || str_starts_with($sought, $held));

        $isInside = preg_match(self::UNSPACED, $sought) === 1 && str_contains($held, $sought);

        if ($isStem || $isInside) {
            return 0.6;
        }

        return 0.0;
    }

    /**
     * @template TEntry
     *
     * @param  list<TEntry>  $entries
     * @param  array<int, float>  $scores
     * @return list<TEntry>
     */
    private function ranked(array $entries, array $scores): array
    {
        ksort($scores);

        arsort($scores);

        return array_map(static fn (int $at): mixed => $entries[$at], array_keys($scores));
    }
}
