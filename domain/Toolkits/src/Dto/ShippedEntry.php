<?php

declare(strict_types=1);

namespace Domain\Toolkits\Dto;

use App\Engine\Attributes\KeyedByName;
use App\Engine\Data\JournalDto;
use Domain\Toolkits\Data\EntryDefinitionData;

/**
 * One entry of the catalogue a release ships: its key, its name and its definition, whose pins name entries of the
 * same release.
 */
final class ShippedEntry extends JournalDto
{
    public function __construct(
        public readonly string $key,
        public readonly string $name,
        public readonly EntryDefinitionData $definition,
    ) {}

    /**
     * The values the catalogue's digest is made of.
     *
     * @return array{key: string, name: string, definition: array<string, mixed>}
     */
    public function digestedValues(): array
    {
        return [
            'key' => $this->key,
            'name' => $this->name,
            'definition' => $this->definition->toArray(),
        ];
    }

    /**
     * Whether every entry this one names is among the keys.
     *
     * @param  array<string, true>  $keys
     * @return bool
     */
    public function namesOnly(array $keys): bool
    {
        $links = $this->definition->links();

        return array_all($links, static fn (EntryLink $link): bool => isset($keys[$link->reference->key]));
    }

    /**
     * Whether an install step of Dockerfile lines names the digest of its own inputs.
     */
    public function holdsLinesDigest(): bool
    {
        return $this->definition->installStep()->namesDigestOfInputs();
    }

    /**
     * The entry's definition with every pin moved to the version the catalogue holds of its key.
     *
     * @param  array<string, int>  $versions  the version of each key of the release, keyed by key
     * @return EntryDefinitionData
     */
    public function pinnedTo(array $versions): EntryDefinitionData
    {
        return EntryDefinitionData::from([
            'type' => $this->definition->type,
            'value' => self::repinned($this->definition->value, $versions),
        ]);
    }

    /**
     * The value with the version of each reference in it set to the one of its key.
     *
     * @param  array<array-key, mixed>  $value
     * @param  array<string, int>  $versions
     * @return array<array-key, mixed>
     */
    #[KeyedByName('each field of the value of a definition')]
    private static function repinned(array $value, array $versions): array
    {
        $isReference = array_keys($value) === ['key', 'version'] && is_string($value['key']);

        if ($isReference) {
            return [
                'key' => $value['key'],
                'version' => $versions[$value['key']],
            ];
        }

        return array_map(self::repinnedItem(?, $versions), $value);
    }

    /**
     * One item of a value with the references in it repinned.
     *
     * @param  mixed  $item
     * @param  array<string, int>  $versions
     * @return mixed
     */
    private static function repinnedItem(mixed $item, array $versions): mixed
    {
        if (! is_array($item)) {
            return $item;
        }

        return self::repinned($item, $versions);
    }
}
