<?php

declare(strict_types=1);

namespace App\Engine\Search;

use App\Engine\Domains\QueryLimit;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Search\Contracts\SearchedPart;
use App\Engine\Search\Dto\SearchMatch;
use App\Engine\Search\Dto\SearchPart;
use App\Engine\Search\Dto\SearchTerms;
use App\Engine\Search\Dto\SearchWriting;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Contracts\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\Query;
use Illuminate\Support\Str;

/**
 * Reads the lines of a record, and of the parts inside it, that hold what a search looks for.
 */
final readonly class SearchMatchReader
{
    /**
     * The most lines of one record that are read.
     */
    private const int LINE_LIMIT = 50;

    /**
     * The most parts of one record, such as chapters of a document, that are read.
     */
    private const int SECTION_LIMIT = 50;

    /**
     * How many characters of a long line are kept on each side of the words.
     */
    private const int LINE_RADIUS = 160;

    /**
     * @param  SearchTerms  $terms
     * @param  list<string>  $attributes
     */
    public function __construct(private SearchTerms $terms, private array $attributes) {}

    /**
     * The relations to load with this many records, each with only its parts that hold the words. The records share what
     * one query may give, so the parts of many are fewer each.
     *
     * @param  int  $records
     * @return array<string, Closure(Builder): mixed>
     */
    public function loadedSections(int $records): array
    {
        $most = min(self::SECTION_LIMIT, intdiv(QueryLimit::RECORD_LIMIT, max(1, $records)));
        $relations = [];

        foreach ($this->columnsByRelation() as $relation => $columns) {
            $relations[$relation] = $this->matchingSections(?, $columns, $most);
        }

        return $relations;
    }

    /**
     * Gives each record the number of its shown parts that hold the words, counted up to the most parts of one record.
     *
     * @param  Collection<int, covariant Model>  $records
     */
    public function countParts(Collection $records): void
    {
        $first = $records->first();

        if ($first === null) {
            return;
        }

        $counts = $first->newQueryWithoutScopes()
            ->whereKey($records->modelKeys())
            ->select($first->getQualifiedKeyName());

        $counted = [];

        foreach ($this->columnsByRelation() as $relation => $columns) {
            $parts = Relation::noConstraints(static fn (): Relation => $first->{$relation}());

            if (! $parts->getRelated() instanceof SearchedPart) {
                continue;
            }

            $name = Str::snake($relation).'_count';

            $counts->selectSub($this->countOf($parts, $first, $columns), $name);

            $counted[] = $name;
        }

        if ($counted === []) {
            return;
        }

        $found = $counts->toBase()->get()->keyBy($first->getKeyName());

        foreach ($records as $record) {
            foreach ($counted as $name) {
                $record->setAttribute($name, $found[$record->getKey()]->{$name});

                $record->syncOriginalAttribute($name);
            }
        }
    }

    /**
     * The places in the record that hold the words, its own attributes first.
     *
     * @param  Model  $record
     * @return list<SearchMatch>
     */
    public function matchesIn(Model $record): array
    {
        $matches = [];

        foreach ($this->ownTexts($record) as $attribute => $text) {
            array_push($matches, ...$this->linesOf($record, $text, $attribute, $attribute));
        }

        array_push($matches, ...$this->matchesInRelations($record));

        return array_slice($matches, 0, self::LINE_LIMIT);
    }

    /**
     * How many of the words the text of the record, or of a part of it, holds that holds most.
     */
    public function scoreOf(Model $record): int
    {
        $texts = array_values($this->ownTexts($record));

        foreach ($this->columnsByRelation() as $relation => $columns) {
            foreach ($record->getRelation($relation) as $section) {
                foreach ($columns as $column) {
                    $texts[] = (string) $section->getAttribute($column);
                }
            }
        }

        $scores = array_map(fn (string $text): int => count($this->terms->heldIn($text)), $texts);

        return max([0, ...$scores]);
    }

    /**
     * The texts of the record's own attributes that hold what is looked for, by attribute.
     *
     * @param  Model  $record
     * @return array<string, string>
     */
    private function ownTexts(Model $record): array
    {
        if (! $this->terms->covers($record)) {
            return [];
        }

        $texts = [];

        foreach ($this->attributes as $attribute) {
            if (str_contains($attribute, '.')) {
                continue;
            }

            foreach (Option::ensure($record->getAttribute($attribute)) as $value) {
                $text = (string) $value;

                if ($this->terms->isHeldBy($text)) {
                    $texts[$attribute] = $text;
                }
            }
        }

        return $texts;
    }

    /**
     * How many of the parts a search shows by themselves hold the words, also those that were not loaded.
     */
    public function partCountIn(Model $record): int
    {
        $count = 0;

        foreach (array_keys($this->columnsByRelation()) as $relation) {
            if ($record->getRelation($relation)->first() instanceof SearchedPart) {
                $count += (int) $record->getAttribute(Str::snake($relation).'_count');
            }
        }

        return $count;
    }

    /**
     * Counts the parts of one record that hold the words in one of the columns, and stops at the most parts of one.
     *
     * @param  Relation<Model, Model, mixed>  $parts
     * @param  Model  $record
     * @param  list<string>  $columns
     * @return Query\Builder
     */
    private function countOf(Relation $parts, Model $record, array $columns): Query\Builder
    {
        $found = $parts
            ->getRelationExistenceQuery($parts->getRelated()->newQuery(), $record->newQueryWithoutScopes(), ['id'])
            ->limit(self::SECTION_LIMIT);

        $this->terms->limit($found, $parts->getRelated(), $columns);

        $sub = $found->toBase();

        return $sub->newQuery()->fromSub($sub, 'found')->selectRaw('count(*)');
    }

    /**
     * The places in the parts of the record that hold the words.
     *
     * @param  Model  $record
     * @return list<SearchMatch>
     */
    private function matchesInRelations(Model $record): array
    {
        $matches = [];

        foreach ($this->columnsByRelation() as $relation => $columns) {
            foreach ($record->getRelation($relation) as $section) {
                foreach ($columns as $column) {
                    $text = (string) $section->getAttribute($column);
                    $attribute = "{$relation}.{$column}";

                    array_push($matches, ...$this->placesIn($section, $text, $column, $attribute));
                }
            }
        }

        return $matches;
    }

    /**
     * The places in one text of a part: its lines, and for a part shown by itself one place with the text around the
     * words.
     *
     * @param  Model  $section
     * @param  string  $text
     * @param  string  $column
     * @param  string  $attribute
     * @return list<SearchMatch>
     */
    private function placesIn(Model $section, string $text, string $column, string $attribute): array
    {
        $lines = $this->linesOf($section, $text, $column, $attribute);

        if ($lines === [] || ! $section instanceof SearchedPart) {
            return $lines;
        }

        [$first] = $lines;

        $line = $this->terms->around($text);

        return [new SearchMatch($attribute, $first->lineNumber, $line, $first->section, $first->part, $first->writing)];
    }

    /**
     * The lines of one text that hold any of the words.
     *
     * @param  Model  $holder
     * @param  string  $text
     * @param  string  $column
     * @param  string  $attribute
     * @return list<SearchMatch>
     */
    private function linesOf(Model $holder, string $text, string $column, string $attribute): array
    {
        $isColumnOfHolder = $attribute === $column;

        $section = Option::fromValue($holder->getAttribute('number'))->filterNot(
            static fn (): bool => $isColumnOfHolder,
        );

        $part = self::partOf($holder);
        $writing = self::writingOf($holder);
        $matches = [];

        foreach (explode("\n", $text) as $index => $line) {
            $held = $this->terms->heldIn($line);

            if ($held === []) {
                continue;
            }

            $excerpt = Str::excerpt($line, $held[0], ['radius' => self::LINE_RADIUS]);

            $matches[] = new SearchMatch($attribute, $index + 1, $excerpt ?? $line, $section, $part, $writing);
        }

        return $matches;
    }

    /**
     * Who wrote the holder's text and when; none for a holder that keeps no time.
     *
     * @param  Model  $holder
     * @return Option<SearchWriting>
     */
    private static function writingOf(Model $holder): Option
    {
        $writtenAt = Option::fromValue($holder->getAttribute('created_at'));

        if ($writtenAt->isEmpty()) {
            return new None();
        }

        $writerId = SearchTerms::writerColumnOf($holder)->flatMap(
            static fn (string $column): Option => Option::fromValue($holder->getRawOriginal($column)),
        );

        return new Some(new SearchWriting($writerId, CarbonImmutable::instance($writtenAt->get())));
    }

    /**
     * The columns of the parts that are searched, by the relation that holds the parts.
     *
     * @return array<string, list<string>>
     */
    private function columnsByRelation(): array
    {
        $columns = [];

        foreach ($this->attributes as $attribute) {
            if (! str_contains($attribute, '.')) {
                continue;
            }

            [$relation, $column] = explode('.', $attribute, 2);

            $columns[$relation][] = $column;
        }

        return $columns;
    }

    /**
     * Which part of its record the holder is; none for one a search does not show by itself.
     *
     * @param  Model  $holder
     * @return Option<SearchPart>
     */
    private static function partOf(Model $holder): Option
    {
        if ($holder instanceof SearchedPart) {
            return new Some($holder->searchPart());
        }

        return new None();
    }

    /**
     * Narrows the parts to those that hold the words, those with the most words first when the terms are ranked, and
     * the newest first when they are searched parts.
     *
     * @param  Builder  $sections
     * @param  list<string>  $columns
     * @param  int  $most
     */
    private function matchingSections(Builder $sections, array $columns, int $most): void
    {
        $model = $sections->getModel();

        $this->terms->limit($sections, $model, $columns);

        if ($this->terms->isRanked()) {
            [$score, $bindings] = $this->terms->scoreOf($sections->getQuery()->getGrammar(), $columns);

            $sections->orderByRaw("{$score} desc", $bindings);
        }

        if ($model instanceof SearchedPart) {
            $sections->orderByDesc('id');
        }

        $sections->limit($most);
    }
}
