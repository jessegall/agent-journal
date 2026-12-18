<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Menus;

use App\Engine\Options\Option;
use App\Engine\Projects\Enums\FolderMode;
use App\Engine\Records\RecordReference;
use App\Engine\Records\RecordTypeRegistry;
use App\Http\Data\PageActionData;
use App\Http\Menus\Contracts\MenuExtension;
use App\Http\Menus\Data\MenuData;
use App\Http\Menus\Data\MenuGroupData;
use App\Http\Menus\MenuRequest;
use App\Http\Menus\RecordMenu;
use Domain\Projects\Enums\ProjectCheckoutStatus;
use Domain\Projects\Models\ProjectCheckout;
use Override;

/**
 * Adds the other folder choice to the menu of an agent's folder that could not be prepared.
 */
final readonly class ProjectCheckoutMenuExtension implements MenuExtension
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
        $record = RecordReference::findInText($request->subject)->filter($this->isCheckout(...));

        foreach ($record->flatMap(self::failedCheckoutOf(...))->filter(self::isOfChosenMode(...)) as $checkout) {
            $href = route('projects.checkouts.switch', $checkout->id);
            $action = PageActionData::post(self::switchLabelOf($checkout->mode->opposite()), $href);

            return $menu->withGroup(MenuGroupData::ofActions('checkout', [$action]));
        }

        return $menu;
    }

    /**
     * Whether the record is an agent's folder.
     */
    private function isCheckout(RecordReference $record): bool
    {
        return $this->recordTypes->findClassOf($record->type)->isSameAs(Option::fromText(ProjectCheckout::class));
    }

    /**
     * The checkout, when it could not be prepared.
     *
     * @param  RecordReference  $record
     * @return Option<ProjectCheckout>
     */
    private static function failedCheckoutOf(RecordReference $record): Option
    {
        return ProjectCheckout::query()->whereKey($record->id)->withStatus(ProjectCheckoutStatus::Failed)->option();
    }

    /**
     * Whether the checkout's mode is one a person or an agent chose, which a switch may change.
     */
    private static function isOfChosenMode(ProjectCheckout $checkout): bool
    {
        return $checkout->mode->isChosen();
    }

    /**
     * What the action says for the choice it gives.
     */
    private static function switchLabelOf(FolderMode $mode): string
    {
        return match ($mode) {
            FolderMode::ProjectFolder => __('projects.checkout_menu.use_project_folder'),
            FolderMode::SeparateCopy, FolderMode::Worktree => __('projects.checkout_menu.use_separate_copy'),
        };
    }
}
