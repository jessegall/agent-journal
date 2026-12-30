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
use Closure;
use Illuminate\Contracts\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\Query;
use Illuminate\Support\Str;

/**
 * Reads the lines of a record, and of the parts inside it, that hold the words.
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
     * @param  string  $words
     * @param  list<string>  $attributes
     */
    public function __construct(private string $words, private array $attributes) {}

    /**
     * The relations to load with this many records, each with only its parts that hold the words. The records share what
     * one query may give, so the parts of many are fewer each.
     *
     * @param  int  $records
     * @return array<string, Closure(Builder): mixed>
     */
    public function loadedSections(int $records): array
    {
        $literal = addcslashes($this->words, '%_\\');
        $most = min(self::SECTION_LIMIT, intdiv(QueryLimit::RECORD_LIMIT, max(1, $records)));
        $relations = [];

        foreach ($this->columnsByRelation() as $relation => $columns) {
            $relations[$relation] = self::matchingSections(?, $columns, $literal, $most);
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

        foreach ($this->attributes as $attribute) {
            if (! str_contains($attribute, '.')) {
                array_push($matches, ...$this->linesOf($record, $attribute, $attribute));
            }
        }

        array_push($matches, ...$this->matchesInRelations($record));

        return array_slice($matches, 0, self::LINE_LIMIT);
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
        $literal = addcslashes($this->words, '%_\\');

        $found = $parts
            ->getRelationExistenceQuery($parts->getRelated()->newQuery(), $record->newQueryWithoutScopes(), ['id'])
            ->whereAny($columns, 'ilike', "%{$literal}%")
            ->limit(self::SECTION_LIMIT);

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
                    $attribute = "{$relation}.{$column}";

                    array_push($matches, ...$this->linesOf($section, $column, $attribute));
                }
            }
        }

        return $matches;
    }

    /**
     * The lines of one attribute that hold the words.
     *
     * @param  Model  $holder
     * @param  string  $column
     * @param  string  $attribute
     * @return list<SearchMatch>
     */
    private function linesOf(Model $holder, string $column, string $attribute): array
    {
        $value = $holder->getAttribute($column);
        $lines = Option::ensure($value)->map(explode("\n", ?))->getOrElse([]);
        $isColumnOfHolder = $attribute === $column;

        $section = Option::fromValue($holder->getAttribute('number'))->filterNot(
            static fn (): bool => $isColumnOfHolder,
        );

        $part = self::partOf($holder);
        $matches = [];

        foreach ($lines as $index => $line) {
            if (mb_stripos($line, $this->words) === false) {
                continue;
            }

            $excerpt = Str::excerpt($line, $this->words, ['radius' => self::LINE_RADIUS]);

            $matches[] = new SearchMatch($attribute, $index + 1, $excerpt ?? $line, $section, $part);
        }

        return $matches;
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
     * Narrows the parts to those that hold the words, the newest first when they are searched parts.
     *
     * @param  Builder  $sections
     * @param  list<string>  $columns
     * @param  string  $literal
     * @param  int  $most
     */
    private static function matchingSections(Builder $sections, array $columns, string $literal, int $most): void
    {
        $sections->whereAny($columns, 'ilike', "%{$literal}%");

        if ($sections->getModel() instanceof SearchedPart) {
            $sections->orderByDesc('id');
        }

        $sections->limit($most);
    }
}
