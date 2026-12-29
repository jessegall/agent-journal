<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\NoteProviderRead;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use Domain\Integrations\Models\IntegrationAccount;

/**
 * Notifies the open screens that a read at the service of an account ended.
 *
 * @extends Command<null>
 */
#[InternalCommand]
final readonly class NoteProviderReadCommand extends Command
{
    public function __construct(
        #[Target(IntegrationAccount::class)]
        public string $accountId,
    ) {}
}
