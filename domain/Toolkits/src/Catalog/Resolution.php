<?php

declare(strict_types=1);

namespace Domain\Toolkits\Catalog;

use App\Engine\Options\Option;
use Domain\Toolkits\Data\EntryReferenceData;
use Domain\Toolkits\Data\FrozenEntryData;
use Domain\Toolkits\Data\InstallStepData;
use Domain\Toolkits\Data\ToolDefinitionData;
use Domain\Toolkits\Data\ToolkitManifestData;
use Domain\Toolkits\Dto\EntryLink;
use Domain\Toolkits\Enums\EntryType;
use Domain\Toolkits\Exceptions\ToolkitRefused;

/**
 * One resolution of a choice of kits: the entries read for it, the ones reached so far with their links and heights,
 * and the limits they are held to.
 */
final class Resolution
{
    /**
     * The most entries.
     */
    public const int MOST_ENTRIES = 1000;

    /**
     * The most levels.
     */
    private const int MOST_LEVELS = 32;

    /**
     * The most links.
     */
    private const int MOST_LINKS = 4000;

    /**
     * The most argument bytes.
     */
    private const int MOST_ARGUMENT_BYTES = 256;

    /**
     * The program name.
     */
    private const string PROGRAM_NAME = '/^[a-z][a-z0-9._+-]{0,63}$/';

    /**
     * The control character.
     */
    private const string CONTROL_CHARACTER = '/[\x00-\x1f\x7f]/';

    /**
     * Command names of the journal and the shell in every agent's image, which no tool may offer beside the programs'.
     */
    private const array RESERVED_PROGRAMS = [
        'env',
        'journal',
        'sh',
    ];

    /**
     * @var array<string, int>
     */
    private array $versions = [];

    /**
     * @var array<string, int>
     */
    private array $heights = [];

    /**
     * @var array<string, FrozenEntryData>
     */
    private array $included = [];

    /**
     * @var array<string, list<string>>
     */
    private array $children = [];

    private int $linkCount = 0;

    /**
     * @param  array<string, FrozenEntryData>  $loaded  every entry read for the choice, keyed by pin
     * @param  list<string>  $driverPrograms  the command name of every program the journal runs, which no tool may offer
     */
    public function __construct(private readonly array $loaded, private readonly array $driverPrograms) {}

    /**
     * The entry the link names, refused when it is missing or of another type than the link names.
     *
     * @param  array<string, string>  $path
     * @param  EntryLink  $link
     * @return FrozenEntryData
     *
     * @throws ToolkitRefused
     */
    public function entryAt(array $path, EntryLink $link): FrozenEntryData
    {
        $pin = $link->reference->pin();
        $entry = $this->loaded[$pin] ?? throw ToolkitRefused::missing(array_values($path), $pin);

        if (! $entry->hasType($link->type)) {
            throw ToolkitRefused::wrongType(array_values($path), $pin);
        }

        return $entry;
    }

    /**
     * Refuses a second version of an entry the choice already holds at another one.
     *
     * @param  EntryReferenceData  $reference
     *
     * @throws ToolkitRefused
     */
    public function assertOneVersion(EntryReferenceData $reference): void
    {
        $held = $this->versions[$reference->key] ?? $reference->version;

        if ($held !== $reference->version) {
            throw ToolkitRefused::mixedVersions($reference->key, $held, $reference->version);
        }

        $this->versions[$reference->key] = $reference->version;
    }

    /**
     * Refuses a path deeper than the catalogue allows.
     *
     * @param  array<string, string>  $path
     * @param  int  $levels
     * @return void
     *
     * @throws ToolkitRefused
     */
    public function assertDepth(array $path, int $levels): void
    {
        if ($levels > self::MOST_LEVELS) {
            throw ToolkitRefused::tooLarge(array_values($path));
        }
    }

    /**
     * The number of levels below and including the entry, once it was resolved.
     *
     * @param  EntryReferenceData  $reference
     * @return Option<int>
     */
    public function heightOf(EntryReferenceData $reference): Option
    {
        return Option::fromArraysValue($this->heights, $reference->pin());
    }

    /**
     * Takes the entry into the choice, refused past the most entries a choice holds.
     *
     * @param  FrozenEntryData  $entry
     * @param  array<string, string>  $path
     * @return void
     *
     * @throws ToolkitRefused
     */
    public function include(FrozenEntryData $entry, array $path): void
    {
        $pin = $entry->reference->pin();

        $this->included[$pin] = $entry;

        $this->children[$pin] = [];

        if (count($this->included) > self::MOST_ENTRIES) {
            throw ToolkitRefused::tooLarge(array_values($path));
        }
    }

    /**
     * Records that one entry names another, each link once, refused past the most links a choice holds.
     *
     * @param  EntryReferenceData  $parent
     * @param  EntryReferenceData  $child
     * @param  array<string, string>  $path
     * @return void
     *
     * @throws ToolkitRefused
     */
    public function link(EntryReferenceData $parent, EntryReferenceData $child, array $path): void
    {
        $children = $this->children[$parent->pin()];

        if (in_array($child->pin(), $children, true)) {
            return;
        }

        $this->children[$parent->pin()][] = $child->pin();

        $this->linkCount++;

        if ($this->linkCount > self::MOST_LINKS) {
            throw ToolkitRefused::tooLarge(array_values($path));
        }
    }

    /**
     * Marks the entry resolved, with the number of levels below and including it.
     */
    public function complete(EntryReferenceData $reference, int $height): void
    {
        $this->heights[$reference->pin()] = $height;
    }

    /**
     * The manifest of the choice: its entries in build order, its install steps and its digest; refused when two tools
     * offer one program, a program or argument breaks the rules, a step does not have the program a tool names, or the steps share no platform.
     *
     * @param  list<EntryReferenceData>  $chosen
     * @return ToolkitManifestData
     *
     * @throws ToolkitRefused
     */
    public function manifest(array $chosen): ToolkitManifestData
    {
        $entries = $this->buildOrder();

        $this->assertPrograms($entries);
        $this->assertPlatforms($entries);

        $roots = $this->sortedRoots($chosen);
        $stepKeys = $this->stepKeysOf($entries);

        $digest = ToolkitDigest::of([
            'schema' => 1,
            'chosen' => array_map(static fn (EntryReferenceData $root): string => $root->pin(), $roots),
            'entries' => array_map(static fn (FrozenEntryData $entry): array => $entry->toArray(), $entries),
        ]);

        return ToolkitManifestData::from([
            'chosen' => $roots,
            'entries' => $entries,
            'stepKeys' => $stepKeys,
            'digest' => $digest,
        ]);
    }

    /**
     * The included entries with each after every entry it names, the smallest key first where several may come next.
     *
     * @return list<FrozenEntryData>
     */
    private function buildOrder(): array
    {
        $placed = [];
        $order = [];
        $waiting = $this->included;

        ksort($waiting, SORT_STRING);

        while ($waiting !== []) {
            foreach ($waiting as $pin => $entry) {
                if (array_all($this->children[$pin], static fn (string $child): bool => isset($placed[$child]))) {
                    $placed[$pin] = true;

                    $order[] = $entry;

                    unset($waiting[$pin]);

                    continue 2;
                }
            }
        }

        return $order;
    }

    /**
     * Refuses a program offered by two tools, a program name that cannot be a command, and an argument too long or
     * holding a control character.
     *
     * @param  list<FrozenEntryData>  $entries
     * @return void
     *
     * @throws ToolkitRefused
     */
    private function assertPrograms(array $entries): void
    {
        $owners = [];

        foreach ($entries as $entry) {
            $definition = $entry->definition->typed();

            if (! $definition instanceof ToolDefinitionData) {
                continue;
            }

            $step = $this->loaded[$definition->step->pin()];

            foreach ($definition->programs as $program => $source) {
                $isCommandName = preg_match(self::PROGRAM_NAME, $program) === 1;

                $isReserved = in_array($program, [...self::RESERVED_PROGRAMS, ...$this->driverPrograms], true);

                if (! $isCommandName || $isReserved) {
                    throw ToolkitRefused::programName($program);
                }

                foreach (Option::fromArraysValue($owners, $program) as $owner) {
                    throw ToolkitRefused::programTwice($program, $owner, $entry->reference->pin());
                }

                if (! $step->runsAs($program, $source)) {
                    throw ToolkitRefused::programMissing($program, $source, $step->reference->pin());
                }

                $owners[$program] = $entry->reference->pin();
            }

            foreach ($definition->arguments as $argument) {
                $isShort = strlen($argument) <= self::MOST_ARGUMENT_BYTES;
                $hasControl = preg_match(self::CONTROL_CHARACTER, $argument) === 1;

                if (! $isShort || $hasControl) {
                    throw ToolkitRefused::argument($entry->reference->pin());
                }
            }
        }
    }

    /**
     * Refuses install steps that share no platform.
     *
     * @param  list<FrozenEntryData>  $entries
     * @return void
     *
     * @throws ToolkitRefused
     */
    private function assertPlatforms(array $entries): void
    {
        $platformLists = [];

        foreach ($entries as $entry) {
            $definition = $entry->definition->typed();

            if ($definition instanceof InstallStepData) {
                $platformLists[] = $definition->platforms;
            }
        }

        if ($platformLists !== [] && array_intersect(...$platformLists) === []) {
            throw ToolkitRefused::platforms();
        }
    }

    /**
     * The chosen kits, each once, sorted by key.
     *
     * @param  list<EntryReferenceData>  $chosen
     * @return list<EntryReferenceData>
     */
    private function sortedRoots(array $chosen): array
    {
        $roots = [];

        foreach ($chosen as $root) {
            $roots[$root->pin()] = $root;
        }

        ksort($roots, SORT_STRING);

        return array_values($roots);
    }

    /**
     * The keys of the install steps, in build order.
     *
     * @param  list<FrozenEntryData>  $entries
     * @return list<string>
     */
    private function stepKeysOf(array $entries): array
    {
        $steps = array_filter($entries, static fn (FrozenEntryData $entry): bool => $entry->hasType(EntryType::Step));

        return array_values(array_map(static fn (FrozenEntryData $entry): string => $entry->reference->key, $steps));
    }
}
