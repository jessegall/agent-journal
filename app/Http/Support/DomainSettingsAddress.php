<?php

declare(strict_types=1);

namespace App\Http\Support;

use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\DomainRegistry;

/**
 * Where the settings of a domain are, for a link to them.
 */
final readonly class DomainSettingsAddress
{
    /**
     * The address of the domain's section of the settings.
     */
    public static function of(Domain $domain): string
    {
        return route('settings.domains.show', DomainRegistry::keyOf($domain));
    }
}
