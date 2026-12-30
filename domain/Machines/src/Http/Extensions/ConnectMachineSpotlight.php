<?php

declare(strict_types=1);

namespace Domain\Machines\Http\Extensions;

use App\Enums\Icon;
use App\Http\Data\PageActionData;
use App\Http\Menus\Data\MenuItemData;
use App\Http\Spotlight\Contracts\SpotlightSource;
use App\Http\Spotlight\Data\SpotlightItemData;
use App\Http\Spotlight\Enums\SpotlightType;
use Domain\Machines\Http\Settings\MachinesSection;
use Override;

/**
 * Connect machine in the Spotlight.
 */
final readonly class ConnectMachineSpotlight implements SpotlightSource
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function items(): array
    {
        $action = PageActionData::visit(__('machines.spotlight.connect'), route(MachinesSection::ROUTE, absolute: false))
            ->withIcon(Icon::Add);

        return [SpotlightItemData::of(SpotlightType::Action, MenuItemData::fromPageActionData($action))];
    }
}
