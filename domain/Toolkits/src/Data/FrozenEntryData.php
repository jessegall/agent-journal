<?php

declare(strict_types=1);

namespace Domain\Toolkits\Data;

use App\Engine\Data\JournalData;
use Domain\Toolkits\Contracts\EntryDefinition;
use Domain\Toolkits\Dto\EntryCopy;
use Domain\Toolkits\Dto\EntryLink;
use Domain\Toolkits\Enums\EntryOrigin;
use Domain\Toolkits\Enums\EntryType;
use Domain\Toolkits\Enums\StepSource;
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
     * @param  EntryCopy  $copy
     * @return EntryDefinition
     *
     * @throws ToolkitRefused
     */
    public function copied(EntryCopy $copy): EntryDefinition
    {
        return $this->definition->typed()->copied($this->reference->key, $copy);
    }

    /**
     * The command names the entry offers itself.
     *
     * @return list<string>
     */
    public function availablePrograms(): array
    {
        return $this->definition->typed()->availablePrograms();
    }

    /**
     * The digest of an install step's reviewed folder.
     */
    public function recipeDigest(): string
    {
        return (string) $this->definition->value['recipeDigest'];
    }

    /**
     * The program names an install step offers, each with its absolute path in an image.
     *
     * @return array<string, string>
     */
    public function stepExports(): array
    {
        $inputs = $this->definition->value['inputs'];

        if (array_key_exists('exports', $inputs)) {
            return $inputs['exports'];
        }

        return [];
    }

    /**
     * Whether an install step has the program and an image can offer it under the name: one the agent image already
     * holds keeps its own name.
     */
    public function runsAs(string $name, string $program): bool
    {
        $isHeld = array_key_exists($program, $this->stepExports());

        return $isHeld && ($this->installsFiles() || $name === $program);
    }

    /**
     * Whether the entry is an install step that puts files into a folder of its own, not one whose programs the agent
     * image already holds or one of Dockerfile lines.
     */
    public function installsFiles(): bool
    {
        if (! $this->hasType(EntryType::Step)) {
            return false;
        }

        return $this->definition->stepSource()->isNotOneOf(StepSource::Base, StepSource::Lines);
    }

    /**
     * Whether the entry is an install step whose programs the agent image already holds.
     */
    public function isOnBase(): bool
    {
        return $this->hasType(EntryType::Step) && $this->definition->stepSource()->is(StepSource::Base);
    }

    /**
     * Whether the entry is an install step of Dockerfile lines the agent image runs.
     */
    public function runsLines(): bool
    {
        return $this->hasType(EntryType::Step) && $this->definition->stepSource()->is(StepSource::Lines);
    }

    /**
     * The Dockerfile lines of an install step that runs them.
     */
    public function stepLines(): string
    {
        return (string) $this->definition->value['inputs']['lines'];
    }

    /**
     * Whether the step unpacks a release archive.
     */
    public function isFromArchive(): bool
    {
        return $this->definition->stepSource()->is(StepSource::Archive);
    }

    /**
     * What the entry is.
     */
    public function entryType(): EntryType
    {
        return $this->definition->typed()->entryType();
    }

    /**
     * Whether the entry is of the type.
     */
    public function hasType(EntryType $type): bool
    {
        return $this->definition->type->is($type);
    }
}
