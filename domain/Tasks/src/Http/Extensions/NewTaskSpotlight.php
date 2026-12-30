<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Extensions;

use App\Enums\Icon;
use App\Http\Data\DialogReferenceData;
use App\Http\Data\PageActionData;
use App\Http\Menus\Actions\WordsMenuActionData;
use App\Http\Menus\Data\MenuItemData;
use App\Http\Spotlight\Contracts\SpotlightSource;
use App\Http\Spotlight\Data\SpotlightItemData;
use Domain\Tasks\Http\Dialogs\NewTaskDialog;
use Override;

/**
 * New task in the Spotlight, over the page that is open.
 */
final readonly class NewTaskSpotlight implements SpotlightSource
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function items(): array
    {
        $label = __('tasks.actions.label');
        $action = PageActionData::dialog($label, DialogReferenceData::to(NewTaskDialog::class))->withIcon(Icon::Add);

        $words = WordsMenuActionData::from([
            'page' => $action,
            'field' => 'title',
        ]);

        return [SpotlightItemData::making(MenuItemData::action('new-task', $label, $words, Icon::Add))];
    }
}
