<?php

declare(strict_types=1);

namespace App\Domains;

use App\Domains\Attributes\DependsOn;
use App\Domains\Contracts\DomainAvailability;
use App\Support\Reflection\Reflector;

/**
 * Whether a handler or listener marked #[DependsOn] may run now: every domain it names is installed and on.
 */
final readonly class DependedDomains
{
    public function __construct(private DomainRegistry $domains, private DomainAvailability $availability) {}

    /**
     * Whether the class may run; a class with no #[DependsOn] always may.
     */
    public function isRunnable(string $class): bool
    {
        $declaration = Reflector::find($class);

        if ($declaration->isEmpty()) {
            return true;
        }

        foreach ($declaration->get()->attributes(DependsOn::class) as $dependsOn) {
            if (! $this->isRunning($dependsOn->domain)) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param  class-string<Domain>  $domainClass
     */
    private function isRunning(string $domainClass): bool
    {
        $name = DomainEntry::nameOf($domainClass);

        return $this->domains->has($name) && $this->availability->isEnabled($name);
    }
}
