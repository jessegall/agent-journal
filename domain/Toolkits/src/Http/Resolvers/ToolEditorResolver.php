<?php

declare(strict_types=1);

namespace Domain\Toolkits\Http\Resolvers;

use App\Http\Pages\Contracts\PageResolver;
use Domain\Toolkits\Catalog\CatalogueEntrySource;
use Domain\Toolkits\Data\InstallStepChoiceData;
use Domain\Toolkits\Data\ToolEditorData;
use Domain\Toolkits\Data\ToolkitArchiveFormData;
use Domain\Toolkits\Enums\EntryType;
use Domain\Toolkits\Models\ToolkitEntry;
use Illuminate\Database\Eloquent\Collection;
use Override;

/**
 * What the form of a new tool starts with.
 *
 * @implements PageResolver<ToolEditorData>
 */
final readonly class ToolEditorResolver implements PageResolver
{
    /**
     * The install steps that put programs on an image, and the tool names and commands that are taken.
     */
    #[Override]
    public function resolve(): ToolEditorData
    {
        $steps = ToolkitEntry::query()->available()->forType(EntryType::Step)->orderedByName()->get();
        $tools = ToolkitEntry::query()->available()->forType(EntryType::Tool)->orderedByName()->get();
        $choices = self::choicesOf($steps);

        return ToolEditorData::from([
            'steps' => $choices,
            'stepPrograms' => array_column($choices, 'programs', 'key'),
            'takenNames' => self::namesOf($tools),
            'commandOwners' => self::commandOwnersAmong($tools),
            'baseCommands' => CatalogueEntrySource::commandsOfBase($steps->values()->all()),
            'probe' => ToolEditorData::PROBE,
            'saveHref' => ToolEditorData::saveAddress(),
            'toolsHref' => route('toolkits.tools'),
            'archive' => ToolkitArchiveFormData::action(),
        ]);
    }

    /**
     * The install steps a tool may take its programs from: those that install files.
     *
     * @param  Collection<int, ToolkitEntry>  $steps
     * @return list<InstallStepChoiceData>
     */
    private static function choicesOf(Collection $steps): array
    {
        $choices = [];

        foreach ($steps as $step) {
            if ($step->frozen()->installsFiles()) {
                $choices[] = InstallStepChoiceData::from($step);
            }
        }

        return $choices;
    }

    /**
     * The name of each tool, by the name in small letters.
     *
     * @param  Collection<int, ToolkitEntry>  $tools
     * @return array<string, string>
     */
    private static function namesOf(Collection $tools): array
    {
        $names = [];

        foreach ($tools as $tool) {
            $names[mb_strtolower($tool->name)] = $tool->name;
        }

        return $names;
    }

    /**
     * The name of the tool that gives each command.
     *
     * @param  Collection<int, ToolkitEntry>  $tools
     * @return array<string, string>
     */
    private static function commandOwnersAmong(Collection $tools): array
    {
        $owners = [];

        foreach ($tools as $tool) {
            foreach ($tool->availablePrograms() as $command) {
                $owners[$command] = $tool->name;
            }
        }

        return $owners;
    }
}
