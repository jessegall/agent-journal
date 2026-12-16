<?php

declare(strict_types=1);

namespace Domain\Toolkits\Catalog;

use Domain\Profiles\Resources\ProfileResource;
use Domain\Toolkits\Data\CopyToolkitEntryData;
use Domain\Toolkits\Data\CreateToolkitEntryData;
use Domain\Toolkits\Data\EntryDefinitionData;
use Domain\Toolkits\Data\EntryReferenceData;
use Domain\Toolkits\Data\FrozenEntryData;
use Domain\Toolkits\Data\SaveToolkitSelectionData;
use Domain\Toolkits\Data\ToolDefinitionData;
use Domain\Toolkits\Data\UpdateToolkitEntryData;
use Domain\Toolkits\Enums\EntryOrigin;
use Domain\Toolkits\Enums\EntryType;
use Domain\Toolkits\Enums\SelectionMode;
use Domain\Toolkits\Exceptions\ToolkitRefused;
use Domain\Toolkits\Models\ToolkitArchive;
use Domain\Toolkits\Models\ToolkitEntry;
use Generator;
use Illuminate\Support\Str;

/**
 * Makes a toolkit, or the next version of one, from a name and what goes in it, reviewed and ready to save.
 */
final readonly class ToolkitDrafter
{
    private const int KEY_LENGTH = 60;

    /**
     * The key of a name without a letter or digit that a key can hold.
     */
    private const string UNNAMED_KEY = 'toolkit';

    public function __construct(
        private CatalogEntrySource $catalog,
        private EntryReviewer $reviewer,
        private SelectionReviewer $selections,
    ) {}

    /**
     * A new toolkit under a key made of its name.
     *
     * @param  string  $name
     * @param  list<EntryReferenceData>  $contents
     * @return CreateToolkitEntryData
     *
     * @throws ToolkitRefused
     */
    public function creation(string $name, array $contents): CreateToolkitEntryData
    {
        $creation = CreateToolkitEntryData::from([
            'key' => $this->freeKeyFor($name),
            'name' => $name,
            'definition' => $this->definitionOf($contents),
            'preview' => '',
        ]);

        return $creation->seenAs($this->reviewer->creation($creation)->fingerprint);
    }

    /**
     * The next version of the toolkit, made from the version its author saw.
     *
     * @param  ToolkitEntry  $toolkit
     * @param  int  $version
     * @param  string  $name
     * @param  list<EntryReferenceData>  $contents
     * @return UpdateToolkitEntryData
     *
     * @throws ToolkitRefused
     */
    public function change(ToolkitEntry $toolkit, int $version, string $name, array $contents): UpdateToolkitEntryData
    {
        $change = UpdateToolkitEntryData::from([
            'version' => $version,
            'name' => $name,
            'definition' => $this->definitionOf($contents),
            'preview' => '',
        ]);

        return $change->seenAs($this->reviewer->change($toolkit->asResource(), $change)->fingerprint);
    }

    /**
     * A copy of the newest version of a toolkit or a tool under a key made of its name.
     *
     * @param  ToolkitEntry  $entry
     * @param  string  $name
     * @param  array<string, string>  $commands  each command of a tool with its name in the copy
     * @return CopyToolkitEntryData
     *
     * @throws ToolkitRefused
     */
    public function copy(ToolkitEntry $entry, string $name, array $commands): CopyToolkitEntryData
    {
        $copy = CopyToolkitEntryData::from([
            'revision' => $entry->version,
            'key' => $this->freeKeyFor($name),
            'name' => $name,
            'exports' => $commands,
            'preview' => '',
        ]);

        return $copy->seenAs($this->reviewer->copy($entry->frozen(), $copy)->fingerprint);
    }

    /**
     * A Save of exactly these toolkits on the image of the profile, made from the version its author saw.
     *
     * @param  ProfileResource  $profile
     * @param  int  $version
     * @param  list<EntryReferenceData>  $toolkits
     * @return SaveToolkitSelectionData
     *
     * @throws ToolkitRefused
     */
    public function selection(ProfileResource $profile, int $version, array $toolkits): SaveToolkitSelectionData
    {
        $selection = SaveToolkitSelectionData::from([
            'version' => $version,
            'mode' => SelectionMode::Save,
            'chosen' => $toolkits,
            'preview' => '',
        ]);

        return $selection->seenAs($this->selections->review($profile, $selection)->fingerprint);
    }

    /**
     * The entries a checked archive becomes: the install step that puts its programs in a folder of their own, then a tool
     * for each program.
     *
     * @return Generator<int, FrozenEntryData>
     */
    public function entriesOf(ToolkitArchive $archive): Generator
    {
        $name = $archive->name;
        $programs = $archive->programList();
        $stepKey = $this->freeKeyFor("{$name} files");
        $step = $archive->installStep($stepKey);

        yield FrozenEntryData::at($stepKey, 1, $name, EntryOrigin::Local, EntryDefinitionData::of($step));

        foreach ($programs as $program) {
            $tool = ToolDefinitionData::from([
                'step' => [
                    'key' => $stepKey,
                    'version' => 1,
                ],
                'programs' => [
                    $program->command => $program->command,
                ],
                'arguments' => $program->argumentList(),
                'group' => $name,
            ]);

            $key = $this->freeKeyFor($program->command);

            yield FrozenEntryData::at($key, 1, $program->command, EntryOrigin::Local, EntryDefinitionData::of($tool));
        }
    }

    /**
     * The toolkit, tool or install step of the key; refused when there is none.
     *
     * @throws ToolkitRefused
     */
    public function entryNamed(string $key): ToolkitEntry
    {
        $entries = ToolkitEntry::query()->available()->withKeys([$key]);

        return $entries->option()->getOrThrow(ToolkitRefused::missing([], $key));
    }

    /**
     * The toolkits and tools named, each by its key for the version it has now or as key@version.
     *
     * @param  list<string>  $named
     * @return list<EntryReferenceData>
     *
     * @throws ToolkitRefused
     */
    public function referencesOf(array $named): array
    {
        $entries = ToolkitEntry::query()->available()->withKeys($named)->get()->keyBy('key');
        $references = [];

        foreach (array_unique($named) as $name) {
            if (str_contains($name, '@')) {
                $references[] = EntryReferenceData::ofPin($name);

                continue;
            }

            $entry = $entries->get($name) ?? throw ToolkitRefused::missing([], $name);

            $references[] = $entry->frozen()->reference;
        }

        return $references;
    }

    /**
     * The contents as the definition of a toolkit: its own tools and the toolkits in it.
     *
     * @param  list<EntryReferenceData>  $contents
     * @return EntryDefinitionData
     */
    public function definitionOf(array $contents): EntryDefinitionData
    {
        $tree = $this->catalog->treeOfPins($contents);
        $tools = [];
        $includes = [];

        foreach ($contents as $reference) {
            $entry = $tree->entries[$reference->pin()] ?? null;

            if ($entry?->hasType(EntryType::Tool) === true) {
                $tools[] = $reference->toArray();
            } else {
                $includes[] = $reference->toArray();
            }
        }

        return EntryDefinitionData::from([
            'type' => EntryType::Toolkit->value,
            'value' => [
                'tools' => $tools,
                'includes' => $includes,
            ],
        ]);
    }

    /**
     * A key made of the name that no entry has yet, with a number behind it when the plain one is taken.
     */
    public function freeKeyFor(string $name): string
    {
        $slug = Str::slug(Str::limit($name, self::KEY_LENGTH, '')) ?: self::UNNAMED_KEY;
        $startsWithLetter = preg_match('/^[a-z]/', $slug) === 1;
        $plain = $startsWithLetter ? $slug : "toolkit-{$slug}";
        $key = $plain;
        $number = 2;

        while ($this->catalog->isKeyTaken($key)) {
            $key = "{$plain}-{$number}";
            $number++;
        }

        return $key;
    }
}
