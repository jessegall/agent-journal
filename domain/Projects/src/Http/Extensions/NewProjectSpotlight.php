<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Extensions;

use App\Enums\Icon;
use App\Http\Data\DialogReferenceData;
use App\Http\Data\PageActionData;
use App\Http\Menus\Data\MenuItemData;
use App\Http\Spotlight\Contracts\SpotlightSource;
use App\Http\Spotlight\Data\SpotlightItemData;
use App\Http\Spotlight\Enums\SpotlightType;
use Domain\Projects\Http\Dialogs\AddProjectDialog;
use Override;

/**
 * New project in the Spotlight, over the page that is open.
 */
final readonly class NewProjectSpotlight implements SpotlightSource
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function items(): array
    {
        $dialog = DialogReferenceData::to(AddProjectDialog::class);
        $action = PageActionData::dialog(__('projects.actions.label'), $dialog)->withIcon(Icon::Add);

        return [SpotlightItemData::of(SpotlightType::Action, MenuItemData::fromPageActionData($action))];
    }
}
