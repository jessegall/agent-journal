<?php

declare(strict_types=1);

namespace App\Deprecated\Domains;

use App\Deprecated\Domains\Contracts\DomainAvailability;
use Illuminate\Contracts\Container\Container;
use App\Deprecated\Domains\DomainEntry;

/** Resolves an optional capability with its current domain switch, once the caller needs it. 
 * @deprecated
 */
final readonly class DomainServiceSelection
{
    public function __construct(private DomainAvailability $availability, private Container $container) {}

    /**
     * @template T of object
     *
     * @param  class-string<Domain>  $domain
     * @param  class-string<T>  $service
     * @param  class-string<T>  $fallback
     * @return T
     */
    public function choose(string $domain, string $service, string $fallback): object
    {
        $type = $this->availability->isEnabled(DomainEntry::nameOf($domain)) ? $service : $fallback;

        return $this->container->make($type);
    }
}
