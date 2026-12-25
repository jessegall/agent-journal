<?php

declare(strict_types=1);

namespace Domain\Toolkits\Http\Support;

use App\Http\Data\DialogReferenceData;
use App\Http\Data\PageActionData;
use Domain\Toolkits\Data\InstallStepChoiceData;
use Domain\Toolkits\Data\ToolEditorData;
use Domain\Toolkits\Enums\EntryType;
use Domain\Toolkits\Http\Dialogs\ArchiveDialog;
use Domain\Toolkits\Models\ToolkitEntry;
use Illuminate\Database\Eloquent\Collection;

/**
 * What the form of a new tool starts with.
 */
final readonly class ToolEditorReader
{
    /**
     * The install steps that put programs on an image, with the check a tool runs by default.
     */
    public function editor(): ToolEditorData
    {
        $steps = ToolkitEntry::query()->available()->forType(EntryType::Step)->orderedByName()->get();
        $choices = self::choicesOf($steps);

        return ToolEditorData::from([
            'steps' => $choices,
            'stepPrograms' => array_column($choices, 'programs', 'key'),
            'probe' => ToolEditorData::PROBE,
            'saveHref' => ToolEditorData::saveAddress(),
            'toolsHref' => route('toolkits.tools'),
            'archive' => PageActionData::dialog(
                __('toolkits.actions.archive'),
                DialogReferenceData::to(ArchiveDialog::class),
            ),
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
}
