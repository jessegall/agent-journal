<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Menus;

use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use App\Http\Menus\Attributes\ExtendsMenu;
use App\Http\Menus\Contracts\MenuExtension;
use App\Http\Menus\Data\MenuData;
use App\Http\Menus\Data\MenuGroupData;
use App\Http\Menus\MenuRequest;
use App\Http\Menus\RecordMenu;
use Domain\Projects\Http\Support\ProjectImportReader;
use Domain\Projects\Models\Project;
use Override;

/**
 * Adds bringing the files once more to the menu of a project whose import failed.
 */
#[ExtendsMenu(RecordMenu::KEY)]
final readonly class ProjectImportMenuExtension implements MenuExtension
{
    public function __construct(private ProjectImportReader $imports) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function addTo(MenuData $menu, MenuRequest $request): MenuData
    {
        $project = RecordReference::findInText($request->subject)
            ->filter(static fn (RecordReference $record): bool => $record->isOf(Project::class))
            ->flatMap(static fn (RecordReference $record): Option => Project::findById($record->id));

        foreach ($project->flatMap($this->imports->retryOf(...)) as $retry) {
            return $menu->withGroup(MenuGroupData::ofActions('import', [$retry]));
        }

        return $menu;
    }
}
