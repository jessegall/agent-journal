<?php

declare(strict_types=1);

namespace Domain\Toolkits\Catalogue;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Toolkits\Data\EntryDefinitionData;
use Domain\Toolkits\Data\EntryReferenceData;
use Domain\Toolkits\Data\FrozenEntryData;
use Domain\Toolkits\Data\ToolkitVersionData;
use Domain\Toolkits\Dto\ArchiveReview;
use Domain\Toolkits\Dto\EntryChange;
use Domain\Toolkits\Dto\EntryCopy;
use Domain\Toolkits\Dto\EntryCreation;
use Domain\Toolkits\Dto\EntryReview;
use Domain\Toolkits\Enums\EntryOrigin;
use Domain\Toolkits\Enums\EntryType;
use Domain\Toolkits\Exceptions\ToolkitRefused;
use Domain\Toolkits\Models\ToolkitEntry;
use Domain\Toolkits\Resources\ToolkitEntryResource;
use Domain\Toolkits\Support\ToolkitChoiceReader;
use Illuminate\Container\Attributes\Scoped;

/**
 * Reviews a change to the catalogue against the catalogue as it is now: what the entry reaches, its digest and the
 * fingerprint its author must have seen, and for an archive what still names the entry.
 */
#[Scoped]
final readonly class EntryReviewer
{
    public function __construct(
        private ToolkitResolver $resolver,
        private CatalogueEntrySource $catalogue,
        private ToolkitChoiceReader $uses,
    ) {}

    /**
     * The review of a new local toolkit or tool, whose commands no other tool may give; one without the fingerprint its
     * author saw, as an agent's, stands as its own.
     *
     * @param  EntryCreation  $creation
     * @return EntryReview
     *
     * @throws ToolkitRefused
     */
    public function creation(EntryCreation $creation): EntryReview
    {
        $definition = $creation->definition;

        $this->assertProgramsFree($definition->typed()->availablePrograms());

        $candidate = FrozenEntryData::at($creation->key, 1, $creation->name, EntryOrigin::Local, $definition);

        return $this->review('create', $candidate, preview: $creation->preview);
    }

    /**
     * The review of the next revision of a toolkit; one without the fingerprint its author saw, as an agent's, stands
     * as its own.
     *
     * @param  ToolkitEntryResource  $entry
     * @param  EntryChange  $change
     * @return EntryReview
     *
     * @throws ToolkitRefused
     */
    public function change(ToolkitEntryResource $entry, EntryChange $change): EntryReview
    {
        $this->assertToolkit($entry);

        $nextVersion = $change->version + 1;
        $definition = $change->definition;
        $candidate = FrozenEntryData::at($entry->key, $nextVersion, $change->name, $entry->origin, $definition);

        return $this->review('update', $candidate, preview: $change->preview);
    }

    /**
     * The review of a copy of a revision under a new key: a kit keeps its pins, a tool offers its programs under the
     * names given, and an install step moves its files to the new key's folder.
     *
     * @param  FrozenEntryData  $source
     * @param  EntryCopy  $copy
     * @return EntryReview
     *
     * @throws ToolkitRefused
     */
    public function copy(FrozenEntryData $source, EntryCopy $copy): EntryReview
    {
        $definition = $this->copiedDefinition($source, $copy);
        $candidate = FrozenEntryData::at($copy->key, 1, $copy->name, EntryOrigin::Local, $definition);

        return $this->review('copy', $candidate, preview: $copy->preview);
    }

    /**
     * The review of an entry the installed release ships, which nobody had to see first.
     *
     * @param  FrozenEntryData  $candidate
     * @param  array<string, FrozenEntryData>  $saved  entries just saved, by their pin, which are not read again
     * @return EntryReview
     *
     * @throws ToolkitRefused
     */
    public function shipped(FrozenEntryData $candidate, array $saved): EntryReview
    {
        return $this->review('release', $candidate, $saved);
    }

    /**
     * The review of an entry made of a checked release archive, whose commands no other tool may give.
     *
     * @param  FrozenEntryData  $candidate
     * @return EntryReview
     *
     * @throws ToolkitRefused
     */
    public function checked(FrozenEntryData $candidate): EntryReview
    {
        $this->assertProgramsFree($candidate->availablePrograms());

        return $this->review('archive', $candidate);
    }

    /**
     * The review of an entry of a tool written by hand, whose commands no other tool may give.
     *
     * @param  FrozenEntryData  $candidate
     * @param  array<string, FrozenEntryData>  $saved  entries already saved in this write, by pin
     * @return EntryReview
     *
     * @throws ToolkitRefused
     */
    public function written(FrozenEntryData $candidate, array $saved = []): EntryReview
    {
        $this->assertProgramsFree($candidate->availablePrograms());

        return $this->review('create', $candidate, $saved);
    }

    /**
     * The review of the next revision of an entry of a tool written by hand, whose commands no other tool may give.
     *
     * @param  FrozenEntryData  $candidate
     * @param  array<string, FrozenEntryData>  $saved  revisions already saved in this write, by pin
     * @return EntryReview
     *
     * @throws ToolkitRefused
     */
    public function rewritten(FrozenEntryData $candidate, array $saved = []): EntryReview
    {
        $owners = $this->catalogue->programOwners($candidate->availablePrograms());
        $others = array_diff($owners, [$candidate->reference->key]);

        $this->assertProgramsFree(array_keys($others));

        return $this->review('update', $candidate, $saved);
    }

    /**
     * The review of an archive: the version it was requested at, and the kits, tools and images that still use the
     * entry.
     */
    public function archive(ToolkitEntryResource $entry, ToolkitVersionData $data): ArchiveReview
    {
        return new ArchiveReview(
            $data->version,
            $this->blockerCountOf($entry->key),
            $this->firstBlockersOf($entry->key),
        );
    }

    /**
     * How many kits, tools and records of other domains still use the entry of the key.
     */
    private function blockerCountOf(string $key): int
    {
        $parentCount = $this->catalogue->countParentsOf($key);
        $useCount = $this->uses->countsOf([$key])[$key];

        return $parentCount + $useCount;
    }

    /**
     * The first kits and tools, then the first records of other domains, that still use the entry of the key.
     *
     * @param  string  $key
     * @return list<string>
     */
    private function firstBlockersOf(string $key): array
    {
        return [
            ...$this->catalogue->firstParentsOf($key),
            ...$this->uses->usersOf($key, CatalogueEntrySource::BLOCKER_PAGE),
        ];
    }

    /**
     * The review of the candidate: what it reaches resolved against the catalogue, and its fingerprint over the
     * operation, the candidate, its closure and the current versions of every key it reaches.
     *
     * @param  string  $operation
     * @param  FrozenEntryData  $candidate
     * @param  array<string, FrozenEntryData>  $saved
     * @param  Option<string>  $preview  the fingerprint its author saw; none for a review that stands as its own
     * @return EntryReview
     *
     * @throws ToolkitRefused
     */
    private function review(
        string $operation,
        FrozenEntryData $candidate,
        array $saved = [],
        Option $preview = new None(),
    ): EntryReview {
        $closure = $this->resolver->closureOf($candidate, $this->entriesOf(?, $saved));

        $entries = ToolkitEntry::query()->withKeys($closure->keys())->toBase()
            ->get(['key', 'version', 'archived_at'])->keyBy('key');

        $heads = $entries->whereNull('archived_at')->pluck('version', 'key')->all();

        $fingerprint = ToolkitDigest::of([
            'operation' => $operation,
            'candidate' => $candidate->toArray(),
            'closure' => $closure->digest,
            'heads' => $heads,
        ]);

        $isKeyTaken = $entries->has($candidate->reference->key);

        return EntryReview::of($candidate, $closure, $fingerprint, $isKeyTaken, $preview);
    }

    /**
     * The entries of the pins, from those just saved and else from the catalogue.
     *
     * @param  list<EntryReferenceData>  $pins
     * @param  array<string, FrozenEntryData>  $saved
     * @return array<string, FrozenEntryData>
     */
    private function entriesOf(array $pins, array $saved): array
    {
        $names = array_map(static fn (EntryReferenceData $pin): string => $pin->pin(), $pins);
        $byPin = array_combine($names, $pins);
        $missing = array_diff_key($byPin, $saved);
        $found = array_intersect_key($saved, $byPin);

        if ($missing === []) {
            return $found;
        }

        return [...$found, ...$this->catalogue->entries(array_values($missing))];
    }

    /**
     * The definition of the copy: a tool's programs under their new names, which no other tool may offer, and an
     * install step's files moved to the new key; a kit as it is.
     *
     * @param  FrozenEntryData  $source
     * @param  EntryCopy  $copy
     * @return EntryDefinitionData
     *
     * @throws ToolkitRefused
     */
    private function copiedDefinition(FrozenEntryData $source, EntryCopy $copy): EntryDefinitionData
    {
        $copied = $source->copied($copy);

        $this->assertProgramsFree($copied->availablePrograms());

        return EntryDefinitionData::of($copied);
    }

    /**
     * Refuses a new revision of a tool or an install step: only a toolkit is changed by what goes in it.
     *
     * @param  ToolkitEntryResource  $entry
     *
     * @throws ToolkitRefused
     */
    private function assertToolkit(ToolkitEntryResource $entry): void
    {
        if ($entry->type->isNot(EntryType::Toolkit)) {
            throw ToolkitRefused::notToolkit();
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
        foreach ($this->catalogue->programOwners($programs) as $program => $owner) {
            throw ToolkitRefused::programTaken($program, $owner);
        }
    }
}
