<?php

declare(strict_types=1);

namespace App\Engine\DomainSwitches\Commands\UpdateDomainSwitch;

use App\Engine\Bus\Command;
use App\Engine\DomainSwitches\Data\UpdateDomainSwitchData;
use App\Engine\DomainSwitches\Resources\DomainSwitchResource;

/**
 * Switches a domain of the journal on or off, named by its key, such as memory.
 *
 * @extends Command<DomainSwitchResource>
 */
final readonly class UpdateDomainSwitchCommand extends Command
{
    public function __construct(
        public string $domain,
        public UpdateDomainSwitchData $data,
    ) {}
}
