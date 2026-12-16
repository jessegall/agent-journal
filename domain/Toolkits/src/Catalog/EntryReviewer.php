<?php

declare(strict_types=1);

namespace Domain\Toolkits\Catalog;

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

        $candidate = FrozenEntryData::at($data->key, 1, $data->name, EntryOrigin::Local, $data->definition);

        return $this->review('create', $candidate)->seenAs($data->preview);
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
        $candidate = FrozenEntryData::at($entry->key, $nextVersion, $data->name, $entry->origin, $data->definition);

        return $this->review('update', $candidate)->seenAs($data->preview);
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
        $candidate = FrozenEntryData::at($data->key, 1, $data->name, EntryOrigin::Local, $definition);

        return $this->review('copy', $candidate)->seenAs($data->preview);
    }

    /**
     * The review of an entry the installed release ships, which nobody had to see first.
     *
     * @throws ToolkitRefused
     */
    public function shipped(FrozenEntryData $candidate): EntryReview
    {
        return $this->review('release', $candidate);
    }

    /**
     * The review of an entry made of a checked release archive, whose commands no other tool may give.
     *
     * @throws ToolkitRefused
     */
    public function checked(FrozenEntryData $candidate): EntryReview
    {
        $this->assertProgramsFree($candidate->availablePrograms());

        return $this->review('archive', $candidate);
    }

    /**
     * The review of an archive: the version it was requested at, and the kits, tools and profile choices that still use the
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
     * The review of the candidate: what it reaches resolved against the catalogue, and its fingerprint over the
     * operation, the candidate, its closure and the current versions of every key it reaches.
     *
     * @throws ToolkitRefused
     */
    private function review(string $operation, FrozenEntryData $candidate): EntryReview
    {
        $closure = $this->resolver->closureOf($candidate, $this->catalog->entries(...));

        $fingerprint = ToolkitDigest::of([
            'operation' => $operation,
            'candidate' => $candidate->toArray(),
            'closure' => $closure->digest,
            'heads' => $this->catalog->headsOf($closure->keys()),
        ]);

        $isKeyTaken = $this->catalog->isKeyTaken($candidate->reference->key);

        return EntryReview::of($candidate, $closure, $fingerprint, $isKeyTaken);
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

        $this->assertProgramsFree($copied->availablePrograms());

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
