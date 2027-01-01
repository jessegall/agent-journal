<?php

declare(strict_types=1);

namespace App\Engine\Search\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Reflection\Reflector;
use App\Engine\Search\Attributes\WrittenBy;
use App\Engine\Search\Enums\SearchMatching;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\Grammars\Grammar;
use Illuminate\Support\Str;

/**
 * The words a search looks for, how they have to stand in a text, and whose texts of which period count.
 */
final class SearchTerms extends JournalDto
{
    /**
     * The fewest characters of a word that is looked for by itself, as an index of words finds no shorter one.
     */
    public const int SHORTEST_WORD = 3;

    /**
     * The most words that are looked for by themselves.
     */
    private const int WORD_LIMIT = 8;

    /**
     * How many characters stand on each side of a word in the text shown around it.
     */
    private const int AROUND_RADIUS = 100;

    /**
     * @param  string  $words
     * @param  SearchMatching  $matching
     * @param  Option<list<string>>  $writerIds  the actors whose texts count; none for everybody
     * @param  Option<CarbonImmutable>  $after  the first moment whose texts count
     * @param  Option<CarbonImmutable>  $before  the last moment whose texts count
     * @param  Option<list<string>>  $leftOutWriterIds  the actors whose texts do not count
     */
    public function __construct(
        public readonly string $words,
        public readonly SearchMatching $matching = SearchMatching::Phrase,
        public readonly Option $writerIds = new None(),
        public readonly Option $after = new None(),
        public readonly Option $before = new None(),
        public readonly Option $leftOutWriterIds = new None(),
    ) {}

    /**
     * The words as one phrase, by anyone at any time.
     */
    public static function phrase(string $words): self
    {
        return new self($words);
    }

    /**
     * What is looked for: the phrase, or each word long enough to look for by itself, once.
     *
     * @return list<string>
     */
    public function sought(): array
    {
        if ($this->matching->is(SearchMatching::Phrase)) {
            return [$this->words];
        }

        $words = preg_split('/[^\p{L}\p{N}_\'-]+/u', mb_strtolower($this->words), flags: PREG_SPLIT_NO_EMPTY) ?: [];
        $long = array_filter($words, static fn (string $word): bool => mb_strlen($word) >= self::SHORTEST_WORD);

        return array_slice(array_values(array_unique($long)), 0, self::WORD_LIMIT);
    }

    /**
     * Whether it looks for the phrase alone, whoever wrote it and whenever.
     */
    public function isPlain(): bool
    {
        return $this->matching->is(SearchMatching::Phrase) && ! $this->isNarrowed();
    }

    /**
     * Whether only the texts of some writers or of a period count.
     */
    public function isNarrowed(): bool
    {
        return $this->isWrittenByChosen() || $this->isWithinPeriod();
    }

    /**
     * Whether only the texts of some writers count.
     */
    public function isWrittenByChosen(): bool
    {
        return $this->writerIds->isDefined() || $this->leftOutWriterIds->isDefined();
    }

    /**
     * Whether texts that hold more of the words stand before the others.
     */
    public function isRanked(): bool
    {
        return $this->matching->is(SearchMatching::Any);
    }

    /**
     * Whether only the texts of a period count.
     */
    public function isWithinPeriod(): bool
    {
        return $this->after->isDefined() || $this->before->isDefined();
    }

    /**
     * Keeps the rows of the model that were written by those and in the period that count, and hold the words in one of
     * the columns.
     *
     * @param  Builder  $query
     * @param  Model  $model
     * @param  list<string>  $columns
     * @return void
     */
    public function limit(Builder $query, Model $model, array $columns): void
    {
        if ($this->isWrittenByChosen() && self::writerColumnOf($model)->isEmpty()) {
            $query->whereRaw('false');

            return;
        }

        foreach ($this->writerIds as $writerIds) {
            $query->whereIn(self::writerColumnOf($model)->get(), $writerIds);
        }

        foreach ($this->leftOutWriterIds as $leftOut) {
            $query->whereNotIn(self::writerColumnOf($model)->get(), $leftOut);
        }

        foreach ($this->after as $after) {
            $query->where('created_at', '>=', $after);
        }

        foreach ($this->before as $before) {
            $query->where('created_at', '<=', $before);
        }

        $query->where($this->holdInOne(?, $columns));
    }

    /**
     * How many of the words the column of a row holds that holds most, as SQL with its bindings.
     *
     * @param  Grammar  $grammar
     * @param  list<string>  $columns
     * @return array{literal-string, list<string>}
     */
    public function scoreOf(Grammar $grammar, array $columns): array
    {
        $scores = [];
        $bindings = [];

        foreach ($columns as $column) {
            $cases = [];

            foreach ($this->sought() as $word) {
                $cases[] = "(case when {$grammar->wrap($column)} ilike ? then 1 else 0 end)";

                $bindings[] = self::patternOf($word);
            }

            $scores[] = implode(' + ', $cases);
        }

        /**
         * @var literal-string $joined
         */
        $joined = implode(', ', $scores);

        return ["greatest({$joined})", $bindings];
    }

    /**
     * Whether the row was written by those and in the period that count.
     */
    public function covers(Model $row): bool
    {
        if ($this->isWrittenByChosen() && ! $this->isWrittenByOneOfThem($row)) {
            return false;
        }

        $writtenAt = $row->getAttribute('created_at');

        return $this->after->filter(static fn (CarbonImmutable $after): bool => $after->greaterThan($writtenAt))->isEmpty()
            && $this->before->filter(static fn (CarbonImmutable $before): bool => $before->lessThan($writtenAt))->isEmpty();
    }

    /**
     * Whether the row was written by one of the chosen writers, or by none of those left out.
     */
    private function isWrittenByOneOfThem(Model $row): bool
    {
        $column = self::writerColumnOf($row);

        if ($column->isEmpty()) {
            return false;
        }

        $writerId = $row->getRawOriginal($column->get());

        $isChosen = $this->writerIds->map(in_array($writerId, ?, true))->getOrElse(true);

        return $isChosen
            && $this->leftOutWriterIds->filter(in_array($writerId, ?, true))->isEmpty();
    }

    /**
     * The words the text holds, of those that are looked for.
     *
     * @param  string  $text
     * @return list<string>
     */
    public function heldIn(string $text): array
    {
        return array_values(array_filter(
            $this->sought(),
            static fn (string $word): bool => mb_stripos($text, $word) !== false,
        ));
    }

    /**
     * Whether the text holds what is looked for: every word, or with any of them at least one.
     */
    public function isHeldBy(string $text): bool
    {
        $held = count($this->heldIn($text));

        if ($this->matching->is(SearchMatching::All)) {
            return $held === count($this->sought());
        }

        return $held > 0;
    }

    /**
     * The part of the text in which most of the words stand together, on one line.
     */
    public function around(string $text): string
    {
        $line = Str::squish($text);
        $best = $line;
        $most = 0;

        foreach ($this->heldIn($line) as $word) {
            $excerpt = Str::excerpt($line, $word, ['radius' => self::AROUND_RADIUS]) ?? $line;
            $held = count($this->heldIn($excerpt));

            if ($held > $most) {
                $best = $excerpt;
                $most = $held;
            }
        }

        return $best;
    }

    /**
     * Keeps the rows that hold the words in one of the columns, each column a text of its own.
     *
     * @param  Builder  $query
     * @param  list<string>  $columns
     * @return void
     */
    private function holdInOne(Builder $query, array $columns): void
    {
        $patterns = array_map(self::patternOf(...), $this->sought());

        if (! $this->matching->is(SearchMatching::All)) {
            foreach ($patterns as $pattern) {
                $query->orWhereAny($columns, 'ilike', $pattern);
            }

            return;
        }

        foreach ($columns as $column) {
            $query->orWhere(static function (Builder $text) use ($column, $patterns): void {
                foreach ($patterns as $pattern) {
                    $text->where($column, 'ilike', $pattern);
                }
            });
        }
    }

    /**
     * The pattern of a text that holds the word.
     */
    private static function patternOf(string $word): string
    {
        $literal = addcslashes($word, '%_\\');

        return "%{$literal}%";
    }

    /**
     * The column that holds who wrote a row of the model; none for a model that does not say.
     *
     * @param  Model  $model
     * @return Option<string>
     */
    public static function writerColumnOf(Model $model): Option
    {
        return Reflector::of($model::class)
            ->findAttribute(WrittenBy::class)
            ->map(static fn (WrittenBy $written): string => $written->column);
    }
}
