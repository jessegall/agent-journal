<?php

declare(strict_types=1);

namespace Domain\Toolkits\Tests\Support;

use Domain\Toolkits\Data\EntryReferenceData;
use Domain\Toolkits\Data\FrozenEntryData;
use Domain\Toolkits\Enums\EntryOrigin;

/**
 * A catalogue held in memory for resolver tests, which counts the reads it answers.
 */
final class ListedEntrySource
{
    /**
     * The programs every step of this catalogue has.
     */
    private const array STEP_PROGRAMS = [
        'jq',
        'pip',
        'python',
        'rg',
        'ripgrep',
    ];

    /**
     * @var array<string, FrozenEntryData>
     */
    private array $entries = [];

    public int $reads = 0;

    /**
     * Adds a kit of the tools and kits it names.
     *
     * @param  string  $pin
     * @param  list<string>  $tools
     * @param  list<string>  $includes
     * @return self
     */
    public function kit(string $pin, array $tools = [], array $includes = []): self
    {
        return $this->add($pin, 'toolkit', [
            'tools' => array_map(self::reference(...), $tools),
            'includes' => array_map(self::reference(...), $includes),
        ]);
    }

    /**
     * Adds a tool of one step and the programs it offers.
     *
     * @param  string  $pin
     * @param  string  $step
     * @param  list<string>  $programs
     * @param  list<string>  $arguments
     * @return self
     */
    public function tool(string $pin, string $step, array $programs, array $arguments = ['--version']): self
    {
        return $this->add($pin, 'tool', [
            'step' => self::reference($step),
            'programs' => array_combine($programs, $programs),
            'arguments' => $arguments,
            'group' => 'Search',
        ]);
    }

    /**
     * Adds an install step of the steps it needs and the platforms it runs on.
     *
     * @param  string  $pin
     * @param  list<string>  $requires
     * @param  list<string>  $platforms
     * @return self
     */
    public function step(string $pin, array $requires = [], array $platforms = [
        'linux/amd64',
        'linux/arm64',
    ]): self
    {
        return $this->add($pin, 'step', [
            'requires' => array_map(self::reference(...), $requires),
            'platforms' => $platforms,
            'source' => 'shipped',
            'recipeDigest' => str_repeat('a', 64),
            'inputs' => [
                'exports' => array_fill_keys(self::STEP_PROGRAMS, '/opt/programs/listed/bin/program'),
            ],
        ]);
    }

    /**
     * The entries of the pins the catalogue holds, keyed by their pin.
     *
     * @param  list<EntryReferenceData>  $pins
     * @return array<string, FrozenEntryData>
     */
    public function entries(array $pins): array
    {
        $this->reads++;

        $wanted = array_flip(array_map(static fn (EntryReferenceData $pin): string => $pin->pin(), $pins));

        return array_intersect_key($this->entries, $wanted);
    }

    /**
     * Adds the entry of the pin.
     *
     * @param  string  $pin
     * @param  string  $type
     * @param  array<string, mixed>  $value
     * @return self
     */
    private function add(string $pin, string $type, array $value): self
    {
        $this->entries[$pin] = FrozenEntryData::from([
            'reference' => self::reference($pin),
            'name' => $pin,
            'origin' => EntryOrigin::Local,
            'definition' => [
                'type' => $type,
                'value' => $value,
            ],
        ]);

        return $this;
    }

    /**
     * The reference of a pin written as key@version.
     *
     * @param  string  $pin
     * @return array{key: string, version: int}
     */
    private static function reference(string $pin): array
    {
        [$key, $version] = explode('@', $pin);

        return [
            'key' => $key,
            'version' => (int) $version,
        ];
    }
}
