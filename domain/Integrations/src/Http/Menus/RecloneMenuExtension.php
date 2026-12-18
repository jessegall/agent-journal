<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Menus;

use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use App\Engine\Records\RecordTypeRegistry;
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
    public function __construct(private RecordTypeRegistry $recordTypes) {}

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
        $project = RecordReference::findInText($request->subject)->filter($this->isProject(...));

        foreach ($project->flatMap(self::failedImportOf(...)) as $import) {
            $action = PageActionData::ofCommand(__('integrations.reclone_menu.clone_again'), StartRepositoryReimportCommand::class, $import->id, [
                'notice' => __('integrations.reclone_menu.cloning'),
            ])->withConfirm(__('integrations.reclone_menu.question'));

            return $menu->withGroup(MenuGroupData::ofActions('reclone', [$action]));
        }

        return $menu;
    }

    /**
     * Whether the record is a project.
     */
    private function isProject(RecordReference $record): bool
    {
        return $this->recordTypes->findClassOf($record->type)->isSameAs(Option::fromText(Project::class));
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
     * Whether the import failed and its account can still clone, so a withdrawn service offers no retry.
     */
    private static function hasFailed(RepositoryImport $import): bool
    {
        return $import->hasFailed() && $import->account->canClone();
    }
}
