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
use Override;

/**
 * What the form of a new tool starts with.
 *
 * @implements PageResolver<ToolEditorData>
 */
final readonly class ToolEditorResolver implements PageResolver
{
    public function __construct(private CatalogueEntrySource $catalogue) {}

    /**
     * The install steps that put programs on an image, and the tool names and commands that are taken.
     */
    #[Override]
    public function resolve(): ToolEditorData
    {
        $steps = ToolkitEntry::query()->available()->forType(EntryType::Step)->orderedByName()->get();
        $tools = ToolkitEntry::query()->available()->forType(EntryType::Tool)->orderedByName()->get();
        $choices = [];
        $stepPrograms = [];
        $takenNames = [];
        $owners = [];

        foreach ($steps as $step) {
            if ($step->frozen()->installsFiles()) {
                $choice = InstallStepChoiceData::from($step);

                $choices[] = $choice;

                $stepPrograms[$choice->key] = $choice->programs;
            }
        }

        foreach ($tools as $tool) {
            $takenNames[mb_strtolower($tool->name)] = $tool->name;

            foreach ($tool->availablePrograms() as $command) {
                $owners[$command] = $tool->name;
            }
        }

        return ToolEditorData::from([
            'steps' => $choices,
            'stepPrograms' => $stepPrograms,
            'takenNames' => $takenNames,
            'commandOwners' => $owners,
            'baseCommands' => $this->catalogue->baseCommands(),
            'check' => ToolEditorData::CHECK,
            'saveHref' => ToolEditorData::saveAddress(),
            'toolsHref' => route('toolkits.tools'),
            'archive' => ToolkitArchiveFormData::action(),
        ]);
    }
}
