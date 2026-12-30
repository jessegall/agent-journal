<?php

declare(strict_types=1);

namespace Domain\Automation\Http\Extensions;

use App\Enums\Icon;
use App\Http\Data\PageActionData;
use App\Http\Menus\Data\MenuItemData;
use App\Http\Spotlight\Contracts\SpotlightSource;
use App\Http\Spotlight\Data\SpotlightItemData;
use App\Http\Spotlight\Enums\SpotlightType;
use Override;

/**
 * New automation in the Spotlight.
 */
final readonly class NewAutomationSpotlight implements SpotlightSource
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function items(): array
    {
        $action = PageActionData::visit(__('automation.draft.new'), route('automations.new', absolute: false))
            ->withIcon(Icon::Add);

        return [SpotlightItemData::of(SpotlightType::Action, MenuItemData::fromPageActionData($action))];
    }
}
