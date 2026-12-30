<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\RefreshServiceIcons;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Models\ServiceIcon;

#[Handles(RefreshServiceIconsCommand::class)]
final readonly class RefreshServiceIconsHandler extends CommandHandler
{
    /**
     * Has each icon due, so the next round looks for it; the one there is stays until then.
     */
    public function handle(RefreshServiceIconsCommand $command): void
    {
        ServiceIcon::seekAllAgain();
        IntegrationAccount::seekEveryIconAgain();
    }
}
