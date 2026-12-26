<?php

declare(strict_types=1);

namespace App\Engine\Overview;

/**
 * Writes a record and all that was written about it as lines a person can read too: each value after its name, and each
 * list as points under its name. A value that holds nothing is left out.
 */
final readonly class RecordLines
{
    /**
     * The lines of a record as the tool that reads it whole gives it.
     *
     * @param  array<string, mixed>  $record
     * @return list<string>
     */
    public static function of(array $record): array
    {
        $written = json_decode(json_encode($record, JSON_THROW_ON_ERROR), true, flags: JSON_THROW_ON_ERROR);

        return self::linesOf($written, '');
    }

    /**
     * The lines of the values, each after its name.
     *
     * @param  array<array-key, mixed>  $values
     * @param  string  $indent
     * @return list<string>
     */
    private static function linesOf(array $values, string $indent): array
    {
        $lines = [];

        foreach (array_filter($values, self::holdsSomething(...)) as $name => $value) {
            if (is_array($value)) {
                array_push($lines, "{$indent}{$name}:", ...self::pointsOf($value, $indent));

                continue;
            }

            $lines[] = "{$indent}{$name}: ".self::textOf($value, $indent);
        }

        return $lines;
    }

    /**
     * A point for each entry of a list: its short values on one line, and the lists it holds under it.
     *
     * @param  array<array-key, mixed>  $entries
     * @param  string  $indent
     * @return list<string>
     */
    private static function pointsOf(array $entries, string $indent): array
    {
        if (! array_is_list($entries)) {
            return self::linesOf($entries, "{$indent}  ");
        }

        $lines = [];

        foreach ($entries as $entry) {
            $values = array_filter((array) $entry, self::holdsSomething(...));
            $lists = array_filter($values, is_array(...));
            $texts = array_diff_key($values, $lists);
            $written = array_map(self::textOf(?, "{$indent}  "), $texts);

            array_push($lines, "{$indent}- ".implode(' · ', $written), ...self::linesOf($lists, "{$indent}  "));
        }

        return $lines;
    }

    /**
     * Whether there is anything to write: no empty text or list, no missing value and nothing that is not so.
     */
    private static function holdsSomething(mixed $value): bool
    {
        return ! in_array($value, [null, '', [], false], true);
    }

    /**
     * The value as text, with every next line of it under the first.
     */
    private static function textOf(mixed $value, string $indent): string
    {
        $text = is_bool($value) ? 'yes' : (string) $value;

        return str_replace("\n", "\n{$indent}  ", $text);
    }
}
