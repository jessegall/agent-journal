<?php

declare(strict_types=1);

namespace App\Http\Support;

use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\DomainRegistry;
use App\Engine\Reflection\Reflector;
use App\Http\Attributes\SettingsAddress;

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
        return route('settings.domains.show', self::nameOf($domain));
    }

    /**
     * What the domain is called in that address: the name it chose, or else its key.
     */
    public static function nameOf(Domain $domain): string
    {
        return Reflector::of($domain::class)->findAttribute(SettingsAddress::class)
            ->map(static fn (SettingsAddress $address): string => $address->name)
            ->getOrElse(DomainRegistry::keyOf($domain));
    }
}
