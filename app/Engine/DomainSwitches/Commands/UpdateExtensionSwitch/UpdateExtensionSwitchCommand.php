<?php

declare(strict_types=1);

namespace App\Engine\DomainSwitches\Commands\UpdateExtensionSwitch;

use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Bus\Enums\PageAccess;
use App\Engine\DomainSwitches\Data\UpdateDomainSwitchData;
use App\Engine\Extensions\Models\Extension;
use App\Engine\Extensions\Resources\ExtensionResource;

/**
 * Switches every domain of an installed extension on or off at once.
 *
 * @extends Command<ExtensionResource>
 */
#[PageCommand(PageAccess::Owners)]
final readonly class UpdateExtensionSwitchCommand extends Command
{
    public function __construct(
        #[Target(Extension::class)]
        public string $extensionId,
        public UpdateDomainSwitchData $data,
    ) {}
}
