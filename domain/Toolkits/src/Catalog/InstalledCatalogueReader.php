<?php

declare(strict_types=1);

namespace Domain\Toolkits\Catalog;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Toolkits\Data\FrozenEntryData;
use Domain\Toolkits\Data\ShippedEntryData;
use Domain\Toolkits\Dto\CatalogueChange;
use Domain\Toolkits\Enums\EntryOrigin;
use Domain\Toolkits\Enums\EntryType;
use Domain\Toolkits\Exceptions\ToolkitRefused;
use Domain\Toolkits\Models\ToolkitEntry;
use Generator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Filesystem\Filesystem;
use Symfony\Component\Finder\SplFileInfo;

/**
 * The catalogue this release of the journal ships, read from its resources and checked whole: every pin names an
 * earlier entry of the release, and every install step's reviewed folder holds exactly the files of its digest.
 */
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
        $entries = array_map(static fn (ShippedEntryData $entry): array => $entry->toArray(), $this->entries());

        return ToolkitDigest::of($entries);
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

        foreach ($this->entries() as $shipped) {
            $definition = $shipped->pinnedTo($versions);
            $previous = ToolkitEntry::query()->withKeys([$shipped->key])->option();

            $unchanged = $previous->filter(
                static fn (ToolkitEntry $entry): bool => $entry->holdsRelease($shipped->name, $definition),
            );

            foreach ($unchanged as $entry) {
                $versions[$shipped->key] = $entry->version;

                continue 2;
            }

            $this->assertNotLocal($previous);

            $version = $previous->map(static fn (ToolkitEntry $entry): int => $entry->version + 1)->getOrElse(1);

            $candidate = FrozenEntryData::at(
                $shipped->key,
                $version,
                $shipped->name,
                EntryOrigin::Shipped,
                $definition,
            );

            $versions[$shipped->key] = $version;

            yield CatalogueChange::from(['previous' => $previous, 'review' => $this->reviewer->shipped($candidate)]);
        }
    }

    /**
     * The shipped entries still offered that this release no longer ships.
     *
     * @return Collection<int, ToolkitEntry>
     *
     * @throws ToolkitRefused
     */
    public function retiredEntries(): Collection
    {
        $keys = array_map(static fn (ShippedEntryData $entry): string => $entry->key, $this->entries());

        return ToolkitEntry::query()->available()->shipped()->withoutKeys($keys)->get();
    }

    /**
     * The release's entries, checked.
     *
     * @return list<ShippedEntryData>
     *
     * @throws ToolkitRefused
     */
    private function entries(): array
    {
        $listed = $this->files->getRequire($this->folder.'/catalog.php');
        $entries = array_values(ShippedEntryData::collect($listed, 'array'));
        $listedBefore = [];

        foreach ($entries as $entry) {
            $this->assertPinsListedBefore($entry, $listedBefore);
            $this->assertStepFolder($entry);

            $listedBefore[$entry->key] = true;
        }

        return $entries;
    }

    /**
     * Refuses an entry that names a key the release does not list before it.
     *
     * @param  ShippedEntryData  $entry
     * @param  array<string, true>  $listedBefore
     * @return void
     *
     * @throws ToolkitRefused
     */
    private function assertPinsListedBefore(ShippedEntryData $entry, array $listedBefore): void
    {
        if (! $entry->namesOnly($listedBefore)) {
            throw ToolkitRefused::catalogueDamaged($entry->key);
        }
    }

    /**
     * Refuses an install step whose reviewed folder is missing or holds other files than its digest names.
     *
     * @param  ShippedEntryData  $entry
     *
     * @throws ToolkitRefused
     */
    private function assertStepFolder(ShippedEntryData $entry): void
    {
        if (! $entry->hasType(EntryType::Step)) {
            return;
        }

        $recipeDigest = $entry->recipeDigest();
        $stepFolder = "{$this->folder}/steps/{$entry->key}/{$recipeDigest}";

        if (! $this->files->isDirectory($stepFolder) || $this->folderDigest($stepFolder) !== $recipeDigest) {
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

        return hash('sha256', implode('', $lines));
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
