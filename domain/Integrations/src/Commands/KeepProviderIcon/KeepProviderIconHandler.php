<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\KeepProviderIcon;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Integrations\Models\ServiceIcon;

#[Handles(KeepProviderIconCommand::class)]
final readonly class KeepProviderIconHandler extends CommandHandler
{
    /**
     * Keeps the icon of the host.
     */
    public function handle(KeepProviderIconCommand $command): ServiceIcon
    {
        return $command->found->map(ServiceIcon::keep(...))
            ->getOrCall(static fn (): ServiceIcon => ServiceIcon::miss($command->host));
    }
}
