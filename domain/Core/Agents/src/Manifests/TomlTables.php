<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Manifests;

/**
 * The tables of a TOML text, as far as the names of commands need them: the keys and plain texts on lines of their own.
 */
final readonly class TomlTables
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
     * @param  list<array{string, array<string, string>}>  $tables  each with its name and its entries
     */
    private function __construct(private array $tables) {}

    /**
     * The tables of the text.
     */
    public static function read(string $text): self
    {
        $tables = [];

        foreach (explode("\n", $text) as $line) {
            if (preg_match(self::HEADER, $line, $header) === 1) {
                $tables[] = [$header[1], []];
            } elseif ($tables !== [] && preg_match(self::ENTRY, $line, $entry) === 1) {
                $tables[array_key_last($tables)][1][trim($entry[1], '"')] = trim($entry[2]);
            }
        }

        return new self($tables);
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

        foreach ($this->tables as [$name, $entries]) {
            if ($name === $table) {
                $keys = [...$keys, ...array_map(strval(...), array_keys($entries))];
            }
        }

        return $keys;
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

        foreach ($this->tables as [$name, $entries]) {
            if ($name === $table && preg_match('/^(["\'])(.*?)\1/', $entries[$key] ?? '', $text) === 1) {
                $texts[] = $text[2];
            }
        }

        return $texts;
    }
}
