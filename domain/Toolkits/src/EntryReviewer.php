<?php

declare(strict_types=1);

namespace Domain\Toolkits;

use Domain\Toolkits\Data\CopyToolkitEntryData;
use Domain\Toolkits\Data\CreateToolkitEntryData;
use Domain\Toolkits\Data\EntryDefinitionData;
use Domain\Toolkits\Data\FrozenEntryData;
use Domain\Toolkits\Data\ToolkitVersionData;
use Domain\Toolkits\Data\UpdateToolkitEntryData;
use Domain\Toolkits\Dto\ArchiveReview;
use Domain\Toolkits\Dto\EntryReview;
use Domain\Toolkits\Enums\EntryOrigin;
use Domain\Toolkits\Enums\EntryType;
use Domain\Toolkits\Exceptions\ToolkitRefused;
use Domain\Toolkits\Resources\ToolkitEntryResource;

/**
 * Reviews a change to the catalogue against the catalogue as it is now: what the entry reaches, its digest and the
 * fingerprint its author must have seen, and for an archive what still names the entry.
 */
final readonly class EntryReviewer
{
    public function __construct(
        private ToolkitResolver $resolver,
        private CatalogEntrySource $catalog,
    ) {}

    /**
     * The review of a new local entry.
     *
     * @throws ToolkitRefused
     */
    public function creation(CreateToolkitEntryData $data): EntryReview
    {
        $this->assertWritable($data->definition);

        $candidate = $this->candidate($data->key, EntryOrigin::Local, $data->name, $data->definition, 1);

        return $this->review('create', $candidate, $data->preview);
    }

    /**
     * The review of the next revision of an entry.
     *
     * @throws ToolkitRefused
     */
    public function change(ToolkitEntryResource $entry, UpdateToolkitEntryData $data): EntryReview
    {
        $this->assertWritable($data->definition);

        $nextVersion = $data->version + 1;
        $candidate = $this->candidate($entry->key, $entry->origin, $data->name, $data->definition, $nextVersion);

        return $this->review('update', $candidate, $data->preview);
    }

    /**
     * The review of a copy of a revision under a new key: a kit keeps its pins, a tool offers its programs under the
     * names given, and an install step moves its files to the new key's folder.
     *
     * @throws ToolkitRefused
     */
    public function copy(FrozenEntryData $source, CopyToolkitEntryData $data): EntryReview
    {
        $definition = $this->copiedDefinition($source, $data);
        $candidate = $this->candidate($data->key, EntryOrigin::Local, $data->name, $definition, 1);

        return $this->review('copy', $candidate, $data->preview);
    }

    /**
     * The review of an archive: the version it was asked at, and the kits, tools and profile choices that still use the
     * entry.
     */
    public function archive(ToolkitEntryResource $entry, ToolkitVersionData $data): ArchiveReview
    {
        $blockerCount = $this->catalog->countParentsOf($entry->key) + $this->catalog->countChoicesUsing($entry->key);
        $firstBlockers = [
            ...$this->catalog->firstParentsOf($entry->key),
            ...$this->catalog->firstChoicesUsing($entry->key),
        ];

        return ArchiveReview::from([
            'expectedVersion' => $data->version,
            'blockerCount' => $blockerCount,
            'firstBlockers' => $firstBlockers,
        ]);
    }

    /**
     * The entry as it would be saved at the version.
     */
    private function candidate(
        string $key,
        EntryOrigin $origin,
        string $name,
        EntryDefinitionData $definition,
        int $version,
    ): FrozenEntryData {
        return FrozenEntryData::from([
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
     * The review of the candidate: what it reaches resolved against the catalogue, and its fingerprint over the
     * operation, the candidate, its closure and the current versions of every key it reaches.
     *
     * @throws ToolkitRefused
     */
    private function review(string $operation, FrozenEntryData $candidate, string $givenFingerprint): EntryReview
    {
        $closure = $this->resolver->closureOf($candidate, $this->catalog->entries(...));
        $fingerprint = ToolkitDigest::of([
            'operation' => $operation,
            'candidate' => $candidate->toArray(),
            'closure' => $closure->digest,
            'heads' => $this->catalog->headsOf($closure->keys()),
        ]);
        $isKeyTaken = $this->catalog->isKeyTaken($candidate->reference->key);

        return EntryReview::of($candidate, $closure, $fingerprint, $givenFingerprint, $isKeyTaken);
    }

    /**
     * The definition of the copy: a tool's programs under their new names, which no other tool may offer, and an
     * install step's files moved to the new key; a kit as it is.
     *
     * @throws ToolkitRefused
     */
    private function copiedDefinition(FrozenEntryData $source, CopyToolkitEntryData $data): EntryDefinitionData
    {
        $copied = $source->copied($data);

        $this->assertProgramsFree($copied->offeredPrograms());

        return EntryDefinitionData::of($copied);
    }

    /**
     * Refuses an install step written by hand: steps come only from the journal's own catalogue or a checked release.
     *
     * @throws ToolkitRefused
     */
    private function assertWritable(EntryDefinitionData $definition): void
    {
        if ($definition->type->is(EntryType::Step)) {
            throw ToolkitRefused::stepWritten();
        }
    }

    /**
     * Refuses a program another tool of the catalogue already offers.
     *
     * @param  list<string>  $programs
     * @return void
     *
     * @throws ToolkitRefused
     */
    private function assertProgramsFree(array $programs): void
    {
        foreach ($this->catalog->programOwners($programs) as $program => $owner) {
            throw ToolkitRefused::programTaken($program, $owner);
        }
    }
}
