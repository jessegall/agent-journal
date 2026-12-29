<?php

declare(strict_types=1);

namespace App\Http\Pages\Contracts;

/**
 * Where the page of an outside service a domain keeps itself is found.
 */
interface ListedServicePlace
{
    /**
     * The address of the page of the service with the key.
     */
    public function pageOf(string $key): string;
}
