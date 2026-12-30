<?php

declare(strict_types=1);

namespace App\Http\Pages\Contracts;

/**
 * The sites behind the brand icons of a domain, whose own icons are drawn in their place.
 */
interface ProviderSiteSource
{
    /**
     * The host of the provider behind each brand icon, by the icon's value.
     *
     * @return array<string, string>
     */
    public function sites(): array;
}
