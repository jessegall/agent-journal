<?php

declare(strict_types=1);

namespace App\Engine\DomainSwitches\Data;

use App\Engine\Data\JournalData;

/**
 * Whether a domain is switched on or off.
 */
final class UpdateDomainSwitchData extends JournalData
{
    public function __construct(
        public readonly bool $isOn,
    ) {}
}
