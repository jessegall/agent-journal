<?php

declare(strict_types=1);

namespace Domain\Plugins\Http\Support;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\Some;
use Domain\Chat\ChatDomain;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Plugins\Contracts\DashboardLocation;
use Domain\Plugins\Data\DashboardTabData;
use Domain\Plugins\Resources\ProjectPluginResource;
use Override;

/**
 * The panel beside a chat, which shows the dashboards of the projects its agents work in.
 */
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class ChatDashboardLocation implements DashboardLocation
{
    public function __construct(private InboxContract $inbox, private ChatDashboardFinder $dashboards) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function addressOf(ProjectPluginResource $choice): string
    {
        return route('chats.plugins.show', [
            'inbox' => $this->inbox->id,
            'plugin' => $choice->pluginId,
        ]);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function tabsBeside(ProjectPluginResource $open): array
    {
        $choices = $this->dashboards->choicesIn($this->inbox);

        return DashboardTabData::listOf($choices, $this, new Some($open));
    }
}
