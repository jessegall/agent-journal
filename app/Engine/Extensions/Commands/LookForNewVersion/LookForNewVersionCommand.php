<?php

declare(strict_types=1);

namespace App\Engine\Extensions\Commands\LookForNewVersion;

use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Bus\Enums\PageAccess;
use App\Engine\Extensions\Models\Extension;

/**
 * Has the repository of an extension asked for a newer version now.
 *
 * @extends Command<null>
 */
#[PageCommand(PageAccess::Owners)]
final readonly class LookForNewVersionCommand extends Command
{
    public function __construct(
        #[Target(Extension::class)]
        public string $extensionId,
    ) {}
}
