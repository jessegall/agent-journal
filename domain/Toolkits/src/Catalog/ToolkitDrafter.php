<?php

declare(strict_types=1);

namespace Domain\Toolkits\Catalog;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Toolkits\Data\CopyToolkitEntryData;
use Domain\Toolkits\Data\CreateToolkitEntryData;
use Domain\Toolkits\Data\CustomToolData;
use Domain\Toolkits\Data\EntryDefinitionData;
use Domain\Toolkits\Data\EntryReferenceData;
use Domain\Toolkits\Data\FrozenEntryData;
use Domain\Toolkits\Data\InstallStepData;
use Domain\Toolkits\Data\NewToolData;
use Domain\Toolkits\Data\ToolDefinitionData;
use Domain\Toolkits\Data\ToolkitDefinitionData;
use Domain\Toolkits\Data\UpdateToolkitEntryData;
use Domain\Toolkits\Dto\EntryChange;
use Domain\Toolkits\Dto\EntryCopy;
use Domain\Toolkits\Dto\EntryCreation;
use Domain\Toolkits\Enums\EntryOrigin;
use Domain\Toolkits\Enums\EntryType;
use Domain\Toolkits\Enums\ToolkitGroup;
use Domain\Toolkits\Exceptions\ToolkitRefused;
use Domain\Toolkits\Models\ToolkitEntry;
use Domain\Toolkits\Resources\ToolkitArchiveResource;
use Domain\Toolkits\Resources\ToolkitEntryResource;
use Generator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Str;
use Spatie\LaravelData\Optional;

/**
 * Makes a toolkit, the next version of one or a copy from a name and the names of what goes in it, as it is reviewed.
 */
final readonly class ToolkitDrafter
{
    /**
     * The key length.
     */
    private const int KEY_LENGTH = 60;

    /**
     * The key of a name without a letter or digit that a key can hold.
     */
    private const string UNNAMED_KEY = 'toolkit';

    public function __construct(private CatalogueEntrySource $catalogue) {}

    /**
     * A new toolkit or tool as it is reviewed: a free key made of its name, and the definition its contents or its tool
     * part make.
     *
     * @param  CreateToolkitEntryData  $data
     * @return EntryCreation
     *
     * @throws ToolkitRefused
     */
    public function creationOf(CreateToolkitEntryData $data): EntryCreation
    {
        return new EntryCreation(
            $this->freeKeyFor($data->name),
            $data->name,
            $this->creationDefinitionOf($data),
            self::previewOf($data->preview),
        );
    }

    /**
     * The definition of a new entry: a tool when the data holds a tool part, else a toolkit of its contents.
     *
     * @param  CreateToolkitEntryData  $data
     * @return EntryDefinitionData
     *
     * @throws ToolkitRefused
     */
    private function creationDefinitionOf(CreateToolkitEntryData $data): EntryDefinitionData
    {
        if ($data->tool instanceof NewToolData) {
            return $this->toolDefinitionOf($data->tool);
        }

        $contents = $this->referencesOf($data->contents);

        return $this->definitionOf($contents);
    }

    /**
     * The definition of a new tool: its install step at the version it has now, its commands, its check, and the step's
     * name as its group.
     *
     * @param  NewToolData  $tool
     * @return EntryDefinitionData
     *
     * @throws ToolkitRefused
     */
    private function toolDefinitionOf(NewToolData $tool): EntryDefinitionData
    {
        $step = $this->entryNamed($tool->step);

        $definition = ToolDefinitionData::from([
            'step' => $step->reference(),
            'programs' => $tool->commands,
            'arguments' => $tool->arguments,
            'group' => $step->name,
        ]);

        return EntryDefinitionData::of($definition);
    }

    /**
     * The next revision of the toolkit as it is reviewed: the definition its contents make, under the name it keeps
     * when none is given.
     *
     * @param  ToolkitEntryResource  $toolkit
     * @param  UpdateToolkitEntryData  $data
     * @return EntryChange
     *
     * @throws ToolkitRefused
     */
    public function changeOf(ToolkitEntryResource $toolkit, UpdateToolkitEntryData $data): EntryChange
    {
        $contents = $this->referencesOf($data->contents);
        $name = $data->name instanceof Optional ? $toolkit->name : $data->name;

        return new EntryChange($data->version, $name, $this->definitionOf($contents), self::previewOf($data->preview));
    }

    /**
     * The copy of an entry as it is reviewed: of the revision given or its newest, under a free key made of its name.
     */
    public function copyOf(ToolkitEntryResource $entry, CopyToolkitEntryData $data): EntryCopy
    {
        $revision = $data->revision instanceof Optional ? $entry->version : $data->revision;

        return new EntryCopy(
            revision: $revision,
            key: $this->freeKeyFor($data->name),
            name: $data->name,
            exports: $data->commands,
            preview: self::previewOf($data->preview),
        );
    }

    /**
     * The entries a checked archive becomes: the install step that puts its programs in a folder of their own, then a
     * tool for each program.
     *
     * @param  ToolkitArchiveResource  $archive
     * @return Generator<int, FrozenEntryData>
     */
    public function entriesOf(ToolkitArchiveResource $archive): Generator
    {
        $name = $archive->name;
        $programs = $archive->programs;
        $stepKey = $this->freeKeyFor("{$name}-files");
        $step = InstallStepData::ofArchive($stepKey, $archive->url, $archive->sha256, $archive->platform, $programs);

        yield FrozenEntryData::at($stepKey, 1, $name, EntryOrigin::Local, EntryDefinitionData::of($step));

        foreach ($programs as $program) {
            $tool = ToolDefinitionData::from([
                'step' => [
                    'key' => $stepKey,
                    'version' => 1,
                ],
                'programs' => [$program->command => $program->command],
                'arguments' => $program->argumentList(),
                'group' => $name,
            ]);

            $key = $this->freeKeyFor($program->command);

            yield FrozenEntryData::at($key, 1, $program->command, EntryOrigin::Local, EntryDefinitionData::of($tool));
        }
    }

    /**
     * The entries a custom tool becomes: the step of its Dockerfile lines, the tool of its command on that step, and a
     * toolkit of that tool under Custom.
     *
     * @param  CustomToolData  $data
     * @return Generator<int, FrozenEntryData>
     */
    public function entriesOfCustomTool(CustomToolData $data): Generator
    {
        $name = $data->name;
        $stepKey = $this->freeKeyFor("{$name}-install");

        yield FrozenEntryData::at($stepKey, 1, $name, EntryOrigin::Local, self::customStepOf($data));

        $toolKey = $this->freeKeyFor($data->command());

        $tool = self::customToolOf($data, $stepKey, 1);

        yield FrozenEntryData::at($toolKey, 1, $data->command(), EntryOrigin::Local, $tool);

        $toolkitKey = $this->freeKeyFor("{$name}-toolkit");

        yield FrozenEntryData::at($toolkitKey, 1, $name, EntryOrigin::Local, self::customToolkitOf($toolKey, 1));
    }

    /**
     * The next revisions of a custom tool: its step of the new lines, its tool of the new command on that step, and its
     * toolkit of that tool under the new name; refused for a toolkit that is no custom tool.
     *
     * @param  ToolkitEntry  $toolkit
     * @param  CustomToolData  $data
     * @return Generator<int, FrozenEntryData>
     *
     * @throws ToolkitRefused
     */
    public function revisionsOfCustomTool(ToolkitEntry $toolkit, CustomToolData $data): Generator
    {
        $frozen = $toolkit->frozen();
        $tree = $this->catalogue->treeOf([$toolkit]);
        $tool = $tree->customToolOf($frozen)->getOrThrow(ToolkitRefused::notCustomTool());
        $step = $tree->stepOf($tool)->reference;
        $stepVersion = $step->version + 1;
        $toolVersion = $tool->reference->version + 1;
        $toolkitVersion = $frozen->reference->version + 1;
        $toolKey = $tool->reference->key;

        yield FrozenEntryData::at($step->key, $stepVersion, $data->name, EntryOrigin::Local, self::customStepOf($data));

        $definition = self::customToolOf($data, $step->key, $stepVersion);

        yield FrozenEntryData::at($toolKey, $toolVersion, $data->command(), EntryOrigin::Local, $definition);

        $key = $frozen->reference->key;
        $kit = self::customToolkitOf($toolKey, $toolVersion);

        yield FrozenEntryData::at($key, $toolkitVersion, $data->name, EntryOrigin::Local, $kit);
    }

    /**
     * The install step of a custom tool: its Dockerfile lines, which give its command.
     */
    private static function customStepOf(CustomToolData $data): EntryDefinitionData
    {
        return EntryDefinitionData::of(InstallStepData::ofLines($data->lines, [$data->command()]));
    }

    /**
     * The tool of a custom tool: its command on the step of the version, checked with its arguments.
     */
    private static function customToolOf(CustomToolData $data, string $stepKey, int $stepVersion): EntryDefinitionData
    {
        $command = $data->command();

        $tool = ToolDefinitionData::from([
            'step' => [
                'key' => $stepKey,
                'version' => $stepVersion,
            ],
            'programs' => [$command => $command],
            'arguments' => $data->arguments(),
            'group' => $data->name,
        ]);

        return EntryDefinitionData::of($tool);
    }

    /**
     * The toolkit of a custom tool: that one tool at the version, under Custom.
     */
    private static function customToolkitOf(string $toolKey, int $toolVersion): EntryDefinitionData
    {
        $toolkit = ToolkitDefinitionData::from([
            'tools' => [
                [
                    'key' => $toolKey,
                    'version' => $toolVersion,
                ],
            ],
            'includes' => [],
            'group' => ToolkitGroup::Custom,
        ]);

        return EntryDefinitionData::of($toolkit);
    }

    /**
     * The toolkit, tool or install step of the key; refused when there is none.
     *
     * @param  string  $key
     * @return ToolkitEntry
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
        $entries = ToolkitEntry::query()->available()->withKeys($named)->get();

        return $this->referencesAmong($named, $entries);
    }

    /**
     * The toolkits and tools named, each by its key for the version of the given entry or as key@version.
     *
     * @param  list<string>  $named
     * @param  Collection<int, ToolkitEntry>  $found
     * @return list<EntryReferenceData>
     *
     * @throws ToolkitRefused
     */
    public function referencesAmong(array $named, Collection $found): array
    {
        $entries = $found->keyBy('key');
        $references = [];

        foreach (array_unique($named) as $name) {
            $references[] = EntryReferenceData::ofName($name, $entries);
        }

        return $references;
    }

    /**
     * The contents as the definition of a toolkit: its own tools and the toolkits in it.
     *
     * @param  list<EntryReferenceData>  $contents
     * @return EntryDefinitionData
     */
    private function definitionOf(array $contents): EntryDefinitionData
    {
        $tree = $this->catalogue->treeOfPins($contents);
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
        $plain = self::plainKeyOf($name);
        $key = $plain;
        $number = 2;

        while ($this->catalogue->isKeyTaken($key)) {
            $key = "{$plain}-{$number}";
            $number++;
        }

        return $key;
    }

    /**
     * The key made of the name alone, which starts with a letter.
     */
    private static function plainKeyOf(string $name): string
    {
        $slug = Str::slug(Str::substr($name, 0, self::KEY_LENGTH)) ?: self::UNNAMED_KEY;
        $startsWithLetter = preg_match('/^[a-z]/', $slug) === 1;

        if ($startsWithLetter) {
            return $slug;
        }

        return "toolkit-{$slug}";
    }

    /**
     * The fingerprint of the review the author saw; none when the author gave none, as an agent through a tool.
     *
     * @param  string|Optional  $preview
     * @return Option<string>
     */
    private static function previewOf(string|Optional $preview): Option
    {
        if ($preview instanceof Optional) {
            return None::create();
        }

        return new Some($preview);
    }
}
