<?php

declare(strict_types=1);

namespace App\Engine\Search;

use App\Engine\Options\Option;
use App\Engine\Search\Dto\SearchMatch;
use Closure;
use Illuminate\Contracts\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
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
     * The most parts of one record, such as messages of a chat, that are read.
     */
    private const int PART_LIMIT = 50;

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
     * The relations to load with a record, each with only its parts that hold the words.
     *
     * @return array<string, Closure(Builder): mixed>
     */
    public function loadedParts(): array
    {
        $literal = addcslashes($this->words, '%_\\');
        $relations = [];

        foreach ($this->columnsByRelation() as $relation => $columns) {
            $relations[$relation] = static fn (Builder $parts) => $parts
                ->whereAny($columns, 'ilike', "%{$literal}%")
                ->limit(self::PART_LIMIT);
        }

        return $relations;
    }

    /**
     * The places in the record that hold the words, its own attributes first.
     *
     * @return list<SearchMatch>
     */
    public function matchesIn(Model $record): array
    {
        $matches = [];

        foreach ($this->attributes as $attribute) {
            if (! str_contains($attribute, '.')) {
                $matches = [...$matches, ...$this->linesOf($record, $attribute, $attribute)];
            }
        }

        foreach ($this->columnsByRelation() as $relation => $columns) {
            foreach ($record->getRelation($relation) as $part) {
                foreach ($columns as $column) {
                    $matches = [...$matches, ...$this->linesOf($part, $column, "{$relation}.{$column}")];
                }
            }
        }

        return array_slice($matches, 0, self::LINE_LIMIT);
    }

    /**
     * The lines of one attribute that hold the words.
     *
     * @return list<SearchMatch>
     */
    private function linesOf(Model $holder, string $column, string $attribute): array
    {
        $value = $holder->getAttribute($column);
        $text = $value instanceof Option ? $value->getOrElse('') : (string) $value;
        $part = $attribute === $column ? Option::fromValue(null) : Option::fromValue($holder->getAttribute('number'));
        $matches = [];

        foreach (explode("\n", $text) as $index => $line) {
            if (mb_stripos($line, $this->words) !== false) {
                $excerpt = Str::excerpt($line, $this->words, ['radius' => self::LINE_RADIUS]);
                $matches[] = new SearchMatch($attribute, $index + 1, $excerpt ?? $line, $part);
            }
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
            if (str_contains($attribute, '.')) {
                [$relation, $column] = explode('.', $attribute, 2);
                $columns[$relation][] = $column;
            }
        }

        return $columns;
    }
}
