<?php

declare(strict_types=1);

namespace Domain\Screenshots\Commands\RequestBrowser;

use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Screenshots\Resources\BrowserInstallResource;

/**
 * Asks in a chat for the browser that takes screenshots.
 *
 * @extends Command<BrowserInstallResource>
 */
final readonly class RequestBrowserCommand extends Command implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(Inbox::class)]
        public string $inboxId,
    ) {}
}
