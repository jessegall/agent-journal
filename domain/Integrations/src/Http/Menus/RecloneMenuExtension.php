<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Menus;

use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use App\Http\Data\PageActionData;
use App\Http\Menus\Attributes\ExtendsMenu;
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
#[ExtendsMenu(RecordMenu::KEY)]
final readonly class RecloneMenuExtension implements MenuExtension
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function addTo(MenuData $menu, MenuRequest $request): MenuData
    {
        $project = RecordReference::findInText($request->subject)
            ->filter(static fn (RecordReference $record): bool => $record->isOf(Project::class));

        foreach ($project->flatMap(self::retryOf(...)) as $retry) {
            return $menu->withGroup(MenuGroupData::ofActions('reclone', [$retry]));
        }

        return $menu;
    }

    /**
     * Cloning the repository of the failed import again; none while its account cannot clone, so a service no longer offered
     * shows no retry.
     *
     * @param  RepositoryImport  $import
     * @return Option<PageActionData>
     */
    public static function actionOf(RepositoryImport $import): Option
    {
        $isRetryable = $import->hasFailed() && $import->account->canClone();

        return Option::when($isRetryable, static fn (): PageActionData => PageActionData::ofCommand(
            __('integrations.reclone_menu.clone_again'),
            StartRepositoryReimportCommand::class,
            $import->id,
            ['notice' => __('integrations.reclone_menu.cloning')],
        )->withConfirm(__('integrations.reclone_menu.question')));
    }

    /**
     * Cloning the project's repository again; none unless its newest import failed.
     *
     * @param  RecordReference  $project
     * @return Option<PageActionData>
     */
    private static function retryOf(RecordReference $project): Option
    {
        return RepositoryImport::query()->forProject($project->id)->newestNumberFirst()->option()
            ->flatMap(self::actionOf(...));
    }
}
