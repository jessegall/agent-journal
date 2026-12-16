<?php

declare(strict_types=1);

namespace Domain\Toolkits\Data;

use App\Engine\Data\JournalData;
use Domain\Toolkits\Contracts\EntryDefinition;
use Domain\Toolkits\Dto\EntryLink;
use Domain\Toolkits\Enums\EntryOrigin;
use Domain\Toolkits\Enums\EntryType;
use Domain\Toolkits\Exceptions\ToolkitRefused;

/**
 * One entry as a manifest keeps it: its pin, its name and origin at that version, and its definition.
 */
final class FrozenEntryData extends JournalData
{
    public function __construct(
        public readonly EntryReferenceData $reference,
        public readonly string $name,
        public readonly EntryOrigin $origin,
        public readonly EntryDefinitionData $definition,
    ) {}

    /**
     * The entry of the key as it would be saved at the version.
     */
    public static function at(
        string $key,
        int $version,
        string $name,
        EntryOrigin $origin,
        EntryDefinitionData $definition,
    ): self {
        return self::from([
            'reference' => [
                'key' => $key,
                'version' => $version,
            ],
            'name' => $name,
            'origin' => $origin,
            'definition' => $definition,
        ]);
    }

    /**
     * The entries this one needs, each with the type it must have.
     *
     * @return list<EntryLink>
     */
    public function links(): array
    {
        return $this->definition->typed()->links();
    }

    /**
     * The pins the entry names, keyed by pin.
     *
     * @return array<string, EntryReferenceData>
     */
    public function linkedPins(): array
    {
        $pins = [];

        foreach ($this->links() as $link) {
            $pins[$link->reference->pin()] = $link->reference;
        }

        return $pins;
    }

    /**
     * The definition of a copy of this entry under the copy's key.
     *
     * @throws ToolkitRefused
     */
    public function copied(CopyToolkitEntryData $copy): EntryDefinition
    {
        return $this->definition->typed()->copied($this->reference->key, $copy);
    }

    /**
     * Whether the entry is of the type.
     */
    public function hasType(EntryType $type): bool
    {
        return $this->definition->type->is($type);
    }
}
