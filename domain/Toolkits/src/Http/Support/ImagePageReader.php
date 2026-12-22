<?php

declare(strict_types=1);

namespace Domain\Toolkits\Http\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\ReaderStateData;
use Domain\Toolkits\Catalog\CatalogueEntrySource;
use Domain\Toolkits\Commands\BuildToolkitImage\BuildToolkitImageCommand;
use Domain\Toolkits\Commands\CreateCustomTool\CreateCustomToolCommand;
use Domain\Toolkits\Commands\RetryToolkitBuild\RetryToolkitBuildCommand;
use Domain\Toolkits\Commands\UpdateToolkitImage\UpdateToolkitImageCommand;
use Domain\Toolkits\Data\CatalogueGroupData;
use Domain\Toolkits\Data\FrozenEntryData;
use Domain\Toolkits\Data\ImagePageData;
use Domain\Toolkits\Data\ImageToolData;
use Domain\Toolkits\Data\ImageToolkitData;
use Domain\Toolkits\Data\ToolDefinitionData;
use Domain\Toolkits\Data\ToolkitDefinitionData;
use Domain\Toolkits\Dto\EntryTree;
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
        $tree = $this->catalogue->treeOf($entries->all());
        $toolkits = [];

        foreach ($entries as $entry) {
            $toolkits[$entry->key] = self::toolkitOf($entry->frozen(), $tree, $image);
        }

        $held = array_values(array_intersect_key($toolkits, array_flip($image->toolkits)));
        $failed = self::failedBuildOf($image);
        $state = ReaderStateData::from(['label' => $image->status->label(), 'tone' => $image->status->tone()]);

        return ImagePageData::from([
            'name' => $image->name,
            'state' => $state,
            'facts' => self::factsOf($image),
            'usedBy' => $this->choices->usersOfImage($image->id),
            'toolkits' => $held,
            'changes' => self::changesOf($image, $toolkits),
            'canBuild' => $image->toolkits !== [] && $image->status->isNot(ImageStatus::Building),
            'isBuilding' => $image->status->is(ImageStatus::Building),
            'catalogue' => self::groupsOf($toolkits, $entries->all()),
            'updateHref' => ReaderActionAddress::of(UpdateToolkitImageCommand::class, $image->id),
            'buildHref' => ReaderActionAddress::of(BuildToolkitImageCommand::class, $image->id),
            'customToolHref' => ReaderActionAddress::withoutRecord(CreateCustomToolCommand::class),
            'failure' => $failed->map(static fn (ToolkitBuild $build): string => $build->problemText()),
            'retryHref' => $failed->map(self::retryHrefOf(...)),
        ]);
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
        $commands = $definition instanceof ToolDefinitionData ? array_keys($definition->programs) : [];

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
            if (isset($grouped[$group->value])) {
                $groups[] = CatalogueGroupData::from([
                    'label' => $group->label(),
                    'toolkits' => $grouped[$group->value],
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

        return $definition instanceof ToolkitDefinitionData ? $definition->group : ToolkitGroup::Custom;
    }

    /**
     * The build of the image's last Build that failed, while the image says so.
     *
     * @param  ToolkitImage  $image
     * @return Option<ToolkitBuild>
     */
    private static function failedBuildOf(ToolkitImage $image): Option
    {
        if ($image->status->isNot(ImageStatus::Failed)) {
            return new None();
        }

        return $image->build_digest->flatMap(self::problemBuildOf(...));
    }

    /**
     * The newest build of the selection that failed or stopped.
     *
     * @param  string  $digest
     * @return Option<ToolkitBuild>
     */
    private static function problemBuildOf(string $digest): Option
    {
        return ToolkitBuild::query()->forSelection($digest)->problems()->newestFirst()->option();
    }

    /**
     * Where a retry of the build is sent.
     */
    private static function retryHrefOf(ToolkitBuild $build): string
    {
        return ReaderActionAddress::of(RetryToolkitBuildCommand::class, $build->id, ['version' => $build->version]);
    }
}
