<?php

declare(strict_types=1);

namespace Domain\Toolkits\Http\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\ReaderStateData;
use App\Http\Menus\RecordMenu;
use Domain\Toolkits\Catalogue\CatalogueEntrySource;
use Domain\Toolkits\Commands\BuildToolkitImage\BuildToolkitImageCommand;
use Domain\Toolkits\Commands\RetryToolkitBuild\RetryToolkitBuildCommand;
use Domain\Toolkits\Commands\SaveCustomTool\SaveCustomToolCommand;
use Domain\Toolkits\Commands\TestCustomTool\TestCustomToolCommand;
use Domain\Toolkits\Commands\UpdateToolkitImage\UpdateToolkitImageCommand;
use Domain\Toolkits\Data\CatalogueGroupData;
use Domain\Toolkits\Data\CustomToolData;
use Domain\Toolkits\Data\FrozenEntryData;
use Domain\Toolkits\Data\ImagePageData;
use Domain\Toolkits\Data\ImageTestData;
use Domain\Toolkits\Data\ImageToolData;
use Domain\Toolkits\Data\ImageToolkitData;
use Domain\Toolkits\Data\ToolDefinitionData;
use Domain\Toolkits\Data\ToolkitDefinitionData;
use Domain\Toolkits\Dto\EntryTree;
use Domain\Toolkits\Enums\BuildStatus;
use Domain\Toolkits\Enums\EntryOrigin;
use Domain\Toolkits\Enums\EntryType;
use Domain\Toolkits\Enums\ImageStatus;
use Domain\Toolkits\Enums\ToolkitGroup;
use Domain\Toolkits\Models\ToolkitBuild;
use Domain\Toolkits\Models\ToolkitEntry;
use Domain\Toolkits\Models\ToolkitImage;
use Domain\Toolkits\Support\ToolkitChoiceReader;
use Illuminate\Support\Carbon;

/**
 * Reads what the page of an image shows and changes in place, with the catalogue of toolkits to add to it.
 */
final readonly class ImagePageReader
{
    public function __construct(private CatalogueEntrySource $catalogue, private ToolkitChoiceReader $choices) {}

    /**
     * The page of the image.
     */
    public function read(ToolkitImage $image): ImagePageData
    {
        $entries = ToolkitEntry::query()->available()->forType(EntryType::Toolkit)->orderedByName()->get();
        $listed = array_values($entries->all());
        $tree = $this->catalogue->treeOf($listed);
        $toolkits = [];

        foreach ($entries as $entry) {
            $toolkits[$entry->key] = self::toolkitOf($entry->frozen(), $tree, $image);
        }

        $held = array_values(array_intersect_key($toolkits, array_flip($image->toolkits)));
        $failed = $image->failedBuild();

        $state = ReaderStateData::from([
            'label' => $image->status->label(),
            'tone' => $image->status->tone(),
        ]);

        $pins = self::pinsOf($image, $listed);

        return ImagePageData::builder()
            ->name($image->name)
            ->state($state)
            ->facts(self::factsOf($image))
            ->usedBy($this->choices->usersOfImage($image->id))
            ->toolkits($held)
            ->changes(self::changesOf($image, $toolkits))
            ->builtKeys($image->builtKeys())
            ->canBuild($image->toolkits !== [] && $image->status->isNot(ImageStatus::Building))
            ->isBuilding($image->status->is(ImageStatus::Building))
            ->catalogue(self::groupsOf($toolkits, $listed))
            ->updateHref(ReaderActionAddress::of(UpdateToolkitImageCommand::class, $image->id))
            ->buildHref(ReaderActionAddress::of(BuildToolkitImageCommand::class, $image->id))
            ->saveToolHref(ReaderActionAddress::of(SaveCustomToolCommand::class, $image->id))
            ->testToolHref(ReaderActionAddress::of(TestCustomToolCommand::class, $image->id))
            ->contextMenu(RecordMenu::referenceTo(RecordReference::of($image)))
            ->failure($failed->map(self::problemTextOf(...)))
            ->retryHref($failed->map(self::retryHrefOf(?, $image, $pins)))
            ->failedTool(self::failedToolOf($failed, $image, $listed, $tree))
            ->test(self::testOf($image))
            ->build();
    }

    /**
     * The toolkit as the page shows it, with whether the image holds it.
     */
    private static function toolkitOf(FrozenEntryData $toolkit, EntryTree $tree, ToolkitImage $image): ImageToolkitData
    {
        $tools = [];

        foreach ($tree->toolsUnder($toolkit) as $tool) {
            $tools[] = self::toolOf($tool, $tree);
        }

        return ImageToolkitData::from([
            'key' => $toolkit->reference->key,
            'name' => $toolkit->name,
            'commands' => implode('  ', $tree->commandsUnder($toolkit)),
            'tools' => $tools,
            'isCustom' => $toolkit->origin->is(EntryOrigin::Local),
            'isAdded' => in_array($toolkit->reference->key, $image->toolkits, true),
        ]);
    }

    /**
     * The tool with its commands and what installs it.
     */
    private static function toolOf(FrozenEntryData $tool, EntryTree $tree): ImageToolData
    {
        $definition = $tool->definition->typed();

        if ($definition instanceof ToolDefinitionData) {
            $commands = array_keys($definition->programs);
        } else {
            $commands = [];
        }

        return ImageToolData::from([
            'name' => $tool->name,
            'commands' => implode(' ', $commands),
            'recipe' => self::recipeOf($tree->stepOf($tool)),
        ]);
    }

    /**
     * The Dockerfile lines of a step of lines, or where the programs of another step come from.
     */
    private static function recipeOf(FrozenEntryData $step): string
    {
        if ($step->runsLines()) {
            return $step->stepLines();
        }

        if ($step->isOnBase()) {
            return __('toolkits.images_page.in_base');
        }

        if ($step->isFromArchive()) {
            return __('toolkits.images_page.from_archive');
        }

        return __('toolkits.images_page.from_journal');
    }

    /**
     * When the image was last built well, or that it never was.
     */
    private static function factsOf(ToolkitImage $image): string
    {
        return $image->built_at
            ->map(static fn (string $at): string => __('toolkits.images_page.built', [
                'when' => Carbon::parse($at)->diffForHumans(),
            ]))
            ->getOrElse(__('toolkits.images_page.not_built'));
    }

    /**
     * Each toolkit added or taken out since the last Build, by its name.
     *
     * @param  ToolkitImage  $image
     * @param  array<string, ImageToolkitData>  $toolkits
     * @return list<string>
     */
    private static function changesOf(ToolkitImage $image, array $toolkits): array
    {
        $built = $image->builtKeys();
        $changes = [];

        foreach (array_diff($image->toolkits, $built) as $key) {
            $changes[] = __('toolkits.images_page.added', ['name' => self::nameOf($key, $toolkits)]);
        }

        foreach (array_diff($built, $image->toolkits) as $key) {
            $changes[] = __('toolkits.images_page.removed', ['name' => self::nameOf($key, $toolkits)]);
        }

        return $changes;
    }

    /**
     * The name of the toolkit of the key; its key for one no longer offered.
     *
     * @param  string  $key
     * @param  array<string, ImageToolkitData>  $toolkits
     * @return string
     */
    private static function nameOf(string $key, array $toolkits): string
    {
        return Option::fromArraysValue($toolkits, $key)
            ->map(static fn (ImageToolkitData $toolkit): string => $toolkit->name)
            ->getOrElse($key);
    }

    /**
     * The groups of the catalogue in their order, each with its toolkits by name; a group without any is left out.
     *
     * @param  array<string, ImageToolkitData>  $toolkits
     * @param  list<ToolkitEntry>  $entries
     * @return list<CatalogueGroupData>
     */
    private static function groupsOf(array $toolkits, array $entries): array
    {
        $grouped = [];

        foreach ($entries as $entry) {
            $grouped[self::groupOf($entry)->value][] = $toolkits[$entry->key];
        }

        $groups = [];

        foreach (ToolkitGroup::cases() as $group) {
            foreach (Option::fromArraysValue($grouped, $group->value) as $members) {
                $groups[] = CatalogueGroupData::from([
                    'label' => $group->label(),
                    'toolkits' => $members,
                ]);
            }
        }

        return $groups;
    }

    /**
     * The group the catalogue shows the toolkit in.
     */
    private static function groupOf(ToolkitEntry $entry): ToolkitGroup
    {
        $definition = $entry->definition->typed();

        if ($definition instanceof ToolkitDefinitionData) {
            return $definition->group;
        }

        return ToolkitGroup::Custom;
    }

    /**
     * Where a retry of the failed build is sent: a Build of the image's toolkits once one of them has a newer version,
     * as after its tool was edited, or else the same build again.
     *
     * @param  ToolkitBuild  $build
     * @param  ToolkitImage  $image
     * @param  list<string>  $pins  the image's toolkits at the versions they have now
     * @return string
     */
    private static function retryHrefOf(ToolkitBuild $build, ToolkitImage $image, array $pins): string
    {
        if (array_diff($pins, $image->build_pins) !== []) {
            return ReaderActionAddress::of(BuildToolkitImageCommand::class, $image->id);
        }

        return ReaderActionAddress::of(RetryToolkitBuildCommand::class, $build->id, ['version' => $build->version]);
    }

    /**
     * The custom tool to edit after the failed build: the one among the toolkits of the build whose check failed, or
     * else the first custom tool among them; none without a failed build or for one without a custom tool.
     *
     * @param  Option<ToolkitBuild>  $failed
     * @param  ToolkitImage  $image
     * @param  list<ToolkitEntry>  $entries
     * @param  EntryTree  $tree
     * @return Option<CustomToolData>
     */
    private static function failedToolOf(Option $failed, ToolkitImage $image, array $entries, EntryTree $tree): Option
    {
        if ($failed->isEmpty()) {
            return new None();
        }

        $built = array_flip($image->builtKeys());
        $drafts = [];

        foreach ($entries as $entry) {
            $toolkit = $entry->frozen();
            $tool = $tree->customToolOf($toolkit)->filter(static fn (): bool => isset($built[$entry->key]));

            foreach ($tool as $found) {
                $drafts[$found->reference->key] = self::draftOf($toolkit, $found, $tree);
            }
        }

        $failedKeys = array_flip($failed->get()->failedToolKeys());
        $failing = array_intersect_key($drafts, $failedKeys);
        $ordered = array_values([...$failing, ...$drafts]);

        return Option::fromArraysValue($ordered, 0);
    }

    /**
     * The keys of the image's toolkits with the versions they have now, of those still offered.
     *
     * @param  ToolkitImage  $image
     * @param  list<ToolkitEntry>  $entries
     * @return list<string>
     */
    private static function pinsOf(ToolkitImage $image, array $entries): array
    {
        $pins = [];

        foreach ($entries as $entry) {
            if (in_array($entry->key, $image->toolkits, true)) {
                $pins[] = $entry->reference()->pin();
            }
        }

        return $pins;
    }

    /**
     * The custom tool of the toolkit as its form shows it: its name, its Dockerfile lines and its check.
     */
    private static function draftOf(FrozenEntryData $toolkit, FrozenEntryData $tool, EntryTree $tree): CustomToolData
    {
        $definition = $tool->definition->typed();
        $arguments = $definition instanceof ToolDefinitionData ? $definition->arguments : [];
        $words = [...$tool->availablePrograms(), ...$arguments];

        return CustomToolData::new(
            $toolkit->name,
            $tree->stepOf($tool)->stepLines(),
            implode(' ', $words),
            $toolkit->reference->key,
        );
    }

    /**
     * The image's last test of a tool, with where its build stands; none before its first test.
     *
     * @param  ToolkitImage  $image
     * @return Option<ImageTestData>
     */
    private static function testOf(ToolkitImage $image): Option
    {
        $build = $image->test_digest->flatMap(self::newestBuildOf(...));

        return $image->test_toolkit->map(self::testDataOf(?, $build));
    }

    /**
     * The test of the toolkit as the page shows it: still running while its build is not requested yet.
     *
     * @param  string  $toolkit
     * @param  Option<ToolkitBuild>  $build
     * @return ImageTestData
     */
    private static function testDataOf(string $toolkit, Option $build): ImageTestData
    {
        $status = $build->map(self::statusOf(...))->getOrElse(BuildStatus::Queued);
        $failed = $build->filter(static fn (ToolkitBuild $found): bool => $found->status->isProblem());

        return ImageTestData::from([
            'toolkit' => $toolkit,
            'state' => ReaderStateData::of($status->testLabel(), $status->tone()),
            'isRunning' => $status->isRunning(),
            'output' => $failed->map(self::problemTextOf(...)),
        ]);
    }

    /**
     * The newest build of the selection.
     *
     * @param  string  $digest
     * @return Option<ToolkitBuild>
     */
    private static function newestBuildOf(string $digest): Option
    {
        return ToolkitBuild::query()->forSelection($digest)->newestFirst()->option();
    }

    /**
     * Where the build stands.
     */
    private static function statusOf(ToolkitBuild $build): BuildStatus
    {
        return $build->status;
    }

    /**
     * What went wrong in the build.
     */
    private static function problemTextOf(ToolkitBuild $build): string
    {
        return $build->problemText();
    }
}
