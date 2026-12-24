<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Manifests;

use App\Engine\Options\Option;

/**
 * The tables of a TOML text, as far as the names of commands need them: the keys and plain texts on lines of their own.
 */
final readonly class TomlDocument
{
    /**
     * The name of a table, or of one in a list of tables.
     */
    private const string HEADER = '/^\s*\[{1,2}\s*([^\[\]]+?)\s*\]{1,2}\s*(?:#.*)?$/';

    /**
     * A key and what it is set to.
     */
    private const string ENTRY = '/^([\w-]+|"[^"]+")\s*=\s*(.+)$/';

    /**
     * @param  list<array{name: string, entries: array<string, string>}>  $tables
     */
    private function __construct(private array $tables) {}

    /**
     * The tables of the text.
     */
    public static function read(string $text): self
    {
        $lines = explode("\n", $text);
        $tables = self::tablesIn($lines);

        return new self($tables);
    }

    /**
     * The table headers and their entries in the order they appear.
     *
     * @param  list<string>  $lines
     * @return list<array{name: string, entries: array<string, string>}>
     */
    private static function tablesIn(array $lines): array
    {
        /**
         * @var list<array{name: string, entries: array<string, string>}> $tables
         */
        $tables = [];

        foreach ($lines as $line) {
            if (preg_match(self::HEADER, $line, $header) === 1) {
                $tables[] = [
                    'name' => $header[1],
                    'entries' => [],
                ];
            } elseif ($tables !== [] && preg_match(self::ENTRY, $line, $entry) === 1) {
                $index = array_key_last($tables);
                $table = $tables[$index];

                $table['entries'][trim($entry[1], '"')] = trim($entry[2]);

                $tables[$index] = $table;
            }
        }

        return $tables;
    }

    /**
     * The keys set in the tables with the name.
     *
     * @param  string  $table
     * @return list<string>
     */
    public function keysOf(string $table): array
    {
        $keys = [];

        foreach ($this->tables as ['name' => $name, 'entries' => $entries]) {
            if ($name !== $table) {
                continue;
            }

            $keys = [...$keys, ...array_map(strval(...), array_keys($entries))];
        }

        return array_values(array_filter($keys, self::isName(...)));
    }

    /**
     * The texts the key is set to in the tables with the name.
     *
     * @param  string  $table
     * @param  string  $key
     * @return list<string>
     */
    public function textsOf(string $table, string $key): array
    {
        $texts = [];

        foreach ($this->tables as ['name' => $name, 'entries' => $entries]) {
            if ($name !== $table) {
                continue;
            }

            $value = Option::fromArraysValue($entries, $key)->flatMap(self::quotedName(...));

            array_push($texts, ...$value);
        }

        return $texts;
    }

    /**
     * The command name in a quoted table value, when it has a recognised form.
     *
     * @param  string  $value
     * @return Option<string>
     */
    private static function quotedName(string $value): Option
    {
        preg_match('/^(["\'])(.*?)\1/', $value, $matches);

        return Option::fromArraysValue($matches, 2)->filter(self::isName(...));
    }

    /**
     * Whether a declared command name is a single word and cannot be mistaken for an option.
     */
    private static function isName(string $name): bool
    {
        return preg_match('/^\w[\w.-]{0,59}$/D', $name) === 1;
    }
}
