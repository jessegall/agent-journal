<?php

declare(strict_types=1);

namespace Domain\Toolkits\Catalogue;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Toolkits\Data\EntryDefinitionData;
use Domain\Toolkits\Data\FrozenEntryData;
use Domain\Toolkits\Dto\CatalogueChange;
use Domain\Toolkits\Dto\ShippedEntry;
use Domain\Toolkits\Enums\EntryOrigin;
use Domain\Toolkits\Enums\EntryType;
use Domain\Toolkits\Exceptions\ToolkitRefused;
use Domain\Toolkits\Models\ToolkitEntry;
use Generator;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Filesystem\Filesystem;
use Symfony\Component\Finder\SplFileInfo;

/**
 * The catalogue this release of the journal ships, read from its resources and checked whole: every pin names an
 * earlier entry of the release, and every install step's reviewed folder holds exactly the files of its digest.
 */
#[Scoped]
final readonly class InstalledCatalogueReader
{
    public function __construct(
        private Filesystem $files,
        private EntryReviewer $reviewer,
        private string $folder = __DIR__.'/../../resources',
    ) {}

    /**
     * The digest of the release's catalogue, which names the digest of each reviewed step folder too.
     *
     * @return string
     *
     * @throws ToolkitRefused
     */
    public function digest(): string
    {
        return once(function (): string {
            $entries = array_map(static fn (ShippedEntry $entry): array => $entry->digestedValues(), $this->entries());

            return ToolkitDigest::of($entries);
        });
    }

    /**
     * The review of each entry the release adds or changes, in the release's order; each one is reviewed after the
     * ones before it are saved, so its pins name the revisions they became. A key a local entry holds stops it all.
     *
     * @return Generator<int, CatalogueChange>
     *
     * @throws ToolkitRefused
     */
    public function reviewInstalledRelease(): Generator
    {
        $versions = [];
        $changed = [];

        foreach ($this->entries() as $shipped) {
            $definition = $shipped->pinnedTo($versions);
            $previous = ToolkitEntry::query()->withKeys([$shipped->key])->option();

            $isUnchanged = $previous->filter(
                static fn (ToolkitEntry $entry): bool => $entry->holdsRelease($definition, $shipped->name),
            )->isDefined();

            $versions[$shipped->key] = self::versionAfter($isUnchanged, $previous);

            if (! $isUnchanged) {
                $candidate = self::candidateOf($shipped, $definition, $versions[$shipped->key]);

                yield $this->changeOf($candidate, $changed, $previous);

                $changed[$candidate->reference->pin()] = $candidate;
            }
        }
    }

    /**
     * The version the entry has once the release is installed: the next one when it changes, 1 for a new entry.
     *
     * @param  bool  $isUnchanged
     * @param  Option<ToolkitEntry>  $previous
     * @return int
     */
    private static function versionAfter(bool $isUnchanged, Option $previous = new None()): int
    {
        $version = $previous->map(static fn (ToolkitEntry $entry): int => $entry->version)->getOrElse(0);

        if ($isUnchanged) {
            return $version;
        }

        return $version + 1;
    }

    /**
     * The shipped entry at the version it gets.
     */
    private static function candidateOf(
        ShippedEntry $shipped,
        EntryDefinitionData $definition,
        int $version,
    ): FrozenEntryData {
        return FrozenEntryData::at($shipped->key, $version, $shipped->name, EntryOrigin::Shipped, $definition);
    }

    /**
     * The review of the shipped entry at its new version; refused when a local entry holds its key.
     *
     * @param  FrozenEntryData  $candidate
     * @param  array<string, FrozenEntryData>  $changed  the entries the release changed before this one, by their pin
     * @param  Option<ToolkitEntry>  $previous
     * @return CatalogueChange
     *
     * @throws ToolkitRefused
     */
    private function changeOf(
        FrozenEntryData $candidate,
        array $changed,
        Option $previous = new None(),
    ): CatalogueChange {
        $this->assertNotLocal($previous);

        return new CatalogueChange($previous, $this->reviewer->shipped($candidate, $changed));
    }

    /**
     * The shipped entries still offered that this release no longer ships.
     *
     * @return Collection<int, ToolkitEntry>
     */
    public function retiredEntries(): Collection
    {
        $keys = array_column($this->listedEntries(), 'key');

        return ToolkitEntry::query()->available()->shipped()->withoutKeys($keys)->get();
    }

    /**
     * The release's entries, checked.
     *
     * @return list<ShippedEntry>
     *
     * @throws ToolkitRefused
     */
    private function entries(): array
    {
        $entries = array_values(ShippedEntry::collect($this->listedEntries(), 'array'));
        $listedBefore = [];

        foreach ($entries as $entry) {
            $this->assertPinsListedBefore($entry, $listedBefore);
            $this->assertStepFolder($entry);

            $listedBefore[$entry->key] = true;
        }

        return $entries;
    }

    /**
     * The release's entries as its list writes them, not checked yet.
     *
     * @return list<array{key: string, name: string, definition: array<string, mixed>}>
     */
    private function listedEntries(): array
    {
        return $this->files->getRequire($this->folder.'/catalogue.php');
    }

    /**
     * Refuses an entry that names a key the release does not list before it.
     *
     * @param  ShippedEntry  $entry
     * @param  array<string, true>  $listedBefore
     * @return void
     *
     * @throws ToolkitRefused
     */
    private function assertPinsListedBefore(ShippedEntry $entry, array $listedBefore): void
    {
        if (! $entry->namesOnly($listedBefore)) {
            throw ToolkitRefused::catalogueDamaged($entry->key);
        }
    }

    /**
     * Refuses an install step whose reviewed folder is missing or holds other files than its digest names, and one of
     * Dockerfile lines whose digest is not that of its lines.
     *
     * @param  ShippedEntry  $entry
     *
     * @throws ToolkitRefused
     */
    private function assertStepFolder(ShippedEntry $entry): void
    {
        $definition = $entry->definition;

        if (! $definition->hasType(EntryType::Step)) {
            return;
        }

        if ($definition->runsLines()) {
            $this->assertLinesDigest($entry);

            return;
        }

        $recipeDigest = $definition->recipeDigest();
        $stepFolder = "{$this->folder}/steps/{$entry->key}/{$recipeDigest}";

        if (! $this->files->isDirectory($stepFolder) || $this->folderDigest($stepFolder) !== $recipeDigest) {
            throw ToolkitRefused::catalogueDamaged($entry->key);
        }
    }

    /**
     * Refuses an install step of Dockerfile lines whose digest is not that of its inputs.
     *
     * @param  ShippedEntry  $entry
     *
     * @throws ToolkitRefused
     */
    private function assertLinesDigest(ShippedEntry $entry): void
    {
        if (! $entry->holdsLinesDigest()) {
            throw ToolkitRefused::catalogueDamaged($entry->key);
        }
    }

    /**
     * The SHA-256 of a folder: one line per file sorted by its path, the path, a tab and the file's SHA-256.
     */
    private function folderDigest(string $folder): string
    {
        $lines = [];

        foreach ($this->files->allFiles($folder) as $file) {
            $lines[$file->getRelativePathname()] = $this->lineOf($file);
        }

        ksort($lines, SORT_STRING);

        return hash('sha256', implode($lines));
    }

    /**
     * The line of one file in its folder's digest.
     */
    private function lineOf(SplFileInfo $file): string
    {
        $digest = $this->files->hash($file->getPathname(), 'sha256');

        return "{$file->getRelativePathname()}\t{$digest}\n";
    }

    /**
     * Refuses to ship over a key a local entry holds.
     *
     * @param  Option<ToolkitEntry>  $current
     * @return void
     *
     * @throws ToolkitRefused
     */
    private function assertNotLocal(Option $current = new None()): void
    {
        $local = $current->filter(static fn (ToolkitEntry $entry): bool => $entry->origin->is(EntryOrigin::Local));

        foreach ($local as $entry) {
            throw ToolkitRefused::catalogueCollision($entry->key);
        }
    }
}
