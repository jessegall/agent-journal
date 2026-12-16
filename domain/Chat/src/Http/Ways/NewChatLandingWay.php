<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Ways;

use App\Enums\Icon;
use App\Http\Data\PageActionData;
use App\Http\Data\WayData;
use App\Http\Layouts\Contracts\LandingWay;
use Domain\Core\Agents\Http\Layouts\AgentsPageLayout;
use Override;

/**
 * Starting a new chat, as a card on the agents page.
 */
final readonly class NewChatLandingWay implements LandingWay
{
    #[Override]
    public function page(): string
    {
        return AgentsPageLayout::class;
    }

    #[Override]
    public function way(): WayData
    {
        $href = route('chats.new');
        $create = PageActionData::visit(__('chat.actions.label'), $href);

        return WayData::of(Icon::Speech, $create, __('chat.landing.way_line'));
    }
}
