<?php

declare(strict_types=1);

namespace Domain\Toolkits\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\Option;
use Domain\Toolkits\Data\FrozenEntryData;
use Domain\Toolkits\Enums\EntryOrigin;
use Domain\Toolkits\Enums\EntryType;

/**
 * Entries with everything they reach, by pin, to read what one of them gives: its own tools and those of the toolkits in
 * it, each once.
 */
final class EntryTree extends JournalDto
{
    /**
     * @param  array<string, FrozenEntryData>  $entries
     */
    public function __construct(public readonly array $entries) {}

    /**
     * The tree of these entries alone, with everything they reach.
     *
     * @param  list<FrozenEntryData>  $entries
     * @return self
     */
    public function under(array $entries): self
    {
        $found = [];
        $level = $entries;

        while ($level !== []) {
            foreach ($level as $entry) {
                $found[$entry->reference->pin()] = $entry;
            }

            $level = array_diff_key($this->linkedFrom($level), $found);
        }

        return new self($found);
    }

    /**
     * The entries of the tree the given ones name themselves, by their pins.
     *
     * @param  array<array-key, FrozenEntryData>  $entries
     * @return array<string, FrozenEntryData>
     */
    private function linkedFrom(array $entries): array
    {
        $linked = [];

        foreach ($entries as $entry) {
            $linked += $entry->linkedPins();
        }

        return array_intersect_key($this->entries, $linked);
    }

    /**
     * The tools the entry gives, itself when it is one.
     *
     * @param  FrozenEntryData  $entry
     * @return list<FrozenEntryData>
     */
    public function toolsUnder(FrozenEntryData $entry): array
    {
        if ($entry->hasType(EntryType::Tool)) {
            return [$entry];
        }

        $tools = [];

        foreach ($this->toolsFirst($entry) as $linked) {
            foreach ($this->toolsUnder($linked) as $tool) {
                $tools[$tool->reference->key] = $tool;
            }
        }

        return array_values($tools);
    }

    /**
     * The entries the entry names, its own tools before the toolkits in it.
     *
     * @param  FrozenEntryData  $entry
     * @return list<FrozenEntryData>
     */
    private function toolsFirst(FrozenEntryData $entry): array
    {
        $pins = array_keys($entry->linkedPins());
        $linked = array_map(fn (string $pin): FrozenEntryData => $this->entries[$pin], $pins);
        $tools = array_filter($linked, static fn (FrozenEntryData $found): bool => $found->hasType(EntryType::Tool));

        return [...$tools, ...array_diff_key($linked, $tools)];
    }

    /**
     * The install step that puts the tool on an image.
     */
    public function stepOf(FrozenEntryData $tool): FrozenEntryData
    {
        $pins = array_keys($tool->linkedPins());

        return $this->entries[$pins[0]];
    }

    /**
     * The one tool of a toolkit made here of a few Dockerfile lines; none for any other toolkit.
     *
     * @param  FrozenEntryData  $toolkit
     * @return Option<FrozenEntryData>
     */
    public function customToolOf(FrozenEntryData $toolkit): Option
    {
        $tools = $this->toolsUnder($toolkit);
        $isCustomTool = $toolkit->origin->is(EntryOrigin::Local) && count($tools) === 1;

        return Option::when($isCustomTool, static fn (): FrozenEntryData => $tools[0])
            ->filter(fn (FrozenEntryData $tool): bool => $this->stepOf($tool)->runsLines());
    }

    /**
     * The name of the install step that puts the tool on an image.
     */
    public function stepNameOf(FrozenEntryData $tool): string
    {
        $pins = array_keys($tool->linkedPins());

        return $this->entries[$pins[0]]->name;
    }

    /**
     * The command names the entry gives.
     *
     * @param  FrozenEntryData  $entry
     * @return list<string>
     */
    public function commandsUnder(FrozenEntryData $entry): array
    {
        $names = [];

        foreach ($this->toolsUnder($entry) as $tool) {
            $names = [...$names, ...$tool->availablePrograms()];
        }

        return $names;
    }

    /**
     * The command names of the entry that an install step brings, not the agent image.
     *
     * @param  FrozenEntryData  $entry
     * @return list<string>
     */
    public function installedCommandsUnder(FrozenEntryData $entry): array
    {
        $names = [];

        foreach ($this->toolsUnder($entry) as $tool) {
            if (! $this->isInBase($tool)) {
                $names = [...$names, ...$tool->availablePrograms()];
            }
        }

        return $names;
    }

    /**
     * The names of the toolkits in the entry itself.
     *
     * @param  FrozenEntryData  $entry
     * @return list<string>
     */
    public function includedIn(FrozenEntryData $entry): array
    {
        $names = [];

        foreach ($this->toolsFirst($entry) as $linked) {
            if ($linked->hasType(EntryType::Toolkit)) {
                $names[] = $linked->name;
            }
        }

        return $names;
    }

    /**
     * Whether the agent image already holds everything the entry gives, so adding it changes nothing.
     */
    public function isInBase(FrozenEntryData $entry): bool
    {
        return $this->stepKeysUnder($entry) === [];
    }

    /**
     * The install steps that bring the entry's tools; none for tools the agent image already holds.
     *
     * @param  FrozenEntryData  $entry
     * @return list<string>
     */
    public function stepKeysUnder(FrozenEntryData $entry): array
    {
        $keys = [];

        foreach ($this->toolsUnder($entry) as $tool) {
            foreach (array_keys($tool->linkedPins()) as $pin) {
                $step = $this->entries[$pin];

                if (! $step->isOnBase()) {
                    $keys[$step->reference->key] = $step->reference->key;
                }
            }
        }

        return array_values($keys);
    }

    /**
     * The command names two different tools under the entries both give, each with the keys of those tools.
     *
     * @param  list<FrozenEntryData>  $entries
     * @return array<string, list<string>>
     */
    public function clashesAmong(array $entries): array
    {
        $holders = [];

        foreach ($entries as $entry) {
            foreach ($this->toolsUnder($entry) as $tool) {
                foreach ($tool->availablePrograms() as $name) {
                    $holders[$name][$tool->reference->key] = $tool->reference->key;
                }
            }
        }

        $clashes = array_filter($holders, static fn (array $tools): bool => count($tools) > 1);

        return array_map(array_values(...), $clashes);
    }
}
