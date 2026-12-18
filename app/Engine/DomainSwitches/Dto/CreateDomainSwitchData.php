<?php

declare(strict_types=1);

namespace App\Engine\DomainSwitches\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Domains\Contracts\Domain;

/**
 * The domain a new switch is for, by its class.
 */
final class CreateDomainSwitchData extends JournalDto
{
    /**
     * @param  class-string<Domain>  $domain
     */
    public function __construct(
        public readonly string $domain,
    ) {}
}
