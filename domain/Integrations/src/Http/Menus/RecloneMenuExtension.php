<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Menus;

use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use App\Http\Data\PageActionData;
use App\Http\Menus\Contracts\MenuExtension;
use App\Http\Menus\Data\MenuData;
use App\Http\Menus\Data\MenuGroupData;
use App\Http\Menus\MenuRequest;
use App\Http\Menus\RecordMenu;
use Domain\Integrations\Commands\StartRepositoryReimport\StartRepositoryReimportCommand;
use Domain\Integrations\Models\RepositoryImport;
use Domain\Projects\Models\Project;
use Override;

/**
 * Adds Clone again to the menu of a project whose newest clone failed, cloning the repository's newest commit.
 */
final readonly class RecloneMenuExtension implements MenuExtension
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function menuKey(): string
    {
        return RecordMenu::KEY;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function addTo(MenuData $menu, MenuRequest $request): MenuData
    {
        $project = RecordReference::findInText($request->subject)
            ->filter(static fn (RecordReference $record): bool => $record->isOf(Project::class));

        foreach ($project->flatMap(self::failedImportOf(...)) as $import) {
            $action = PageActionData::ofCommand(__('integrations.reclone_menu.clone_again'), StartRepositoryReimportCommand::class, $import->id, [
                'notice' => __('integrations.reclone_menu.cloning'),
            ])->withConfirm(__('integrations.reclone_menu.question'));

            return $menu->withGroup(MenuGroupData::ofActions('reclone', [$action]));
        }

        return $menu;
    }

    /**
     * The project's newest import, if its clone failed.
     *
     * @param  RecordReference  $project
     * @return Option<RepositoryImport>
     */
    private static function failedImportOf(RecordReference $project): Option
    {
        $newest = RepositoryImport::query()->forProject($project->id)->newestNumberFirst()->option();

        return $newest->filter(self::hasFailed(...));
    }

    /**
     * Whether the import failed and its account can still clone, so a service no longer offered shows no retry.
     */
    private static function hasFailed(RepositoryImport $import): bool
    {
        return $import->hasFailed() && $import->account->canClone();
    }
}
