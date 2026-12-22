<?php

declare(strict_types=1);

namespace Domain\Toolkits\Dto;

use App\Engine\Data\JournalDto;
use Domain\Toolkits\Catalog\ToolkitDigest;
use Domain\Toolkits\Data\EntryDefinitionData;
use Domain\Toolkits\Enums\EntryType;
use Domain\Toolkits\Enums\StepSource;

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
     * The entries this one names.
     *
     * @return list<EntryLink>
     */
    public function links(): array
    {
        return $this->definition->typed()->links();
    }

    /**
     * Whether every entry this one names is among the keys.
     *
     * @param  array<string, true>  $keys
     * @return bool
     */
    public function namesOnly(array $keys): bool
    {
        return array_all($this->links(), static fn (EntryLink $link): bool => isset($keys[$link->reference->key]));
    }

    /**
     * Whether the entry is of the type.
     */
    public function hasType(EntryType $type): bool
    {
        return $this->definition->type->is($type);
    }

    /**
     * The digest of an install step's reviewed folder.
     */
    public function recipeDigest(): string
    {
        return (string) $this->definition->value['recipeDigest'];
    }

    /**
     * Whether the entry is an install step of Dockerfile lines, whose recipe stands in its own inputs.
     */
    public function runsLines(): bool
    {
        return $this->hasType(EntryType::Step) && $this->definition->stepSource()->is(StepSource::Lines);
    }

    /**
     * Whether an install step of Dockerfile lines names the digest of its own inputs.
     */
    public function holdsLinesDigest(): bool
    {
        return ToolkitDigest::of($this->definition->value['inputs']) === $this->recipeDigest();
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
