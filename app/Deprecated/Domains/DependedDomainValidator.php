<?php

declare(strict_types=1);

namespace App\Deprecated\Domains;

use App\Deprecated\Domains\Attributes\DependsOn;
use App\Deprecated\Domains\Contracts\DomainAvailability;
use App\Engine\Reflection\Contracts\ReflectorFactory;
use App\Deprecated\Domains\DomainRegistry;
use App\Deprecated\Domains\DomainEntry;

/**
 * Whether a handler or listener marked #[DependsOn] may run now: every domain it names is installed and on.
 *
 * @deprecated
 */
final readonly class DependedDomainValidator
{
    public function __construct(
        private DomainRegistry $domains,
        private DomainAvailability $availability,
        private ReflectorFactory $reflectors,
    ) {}

    /**
     * Whether the class may run; a class with no #[DependsOn] always may.
     */
    public function isRunnable(string $class): bool
    {
        $declaration = $this->reflectors->find($class);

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
     * @param  class-string<Domain>  $class
     */
    private function isRunning(string $class): bool
    {
        $name = DomainEntry::nameOf($class);

        return $this->domains->has($name) && $this->availability->isEnabled($name);
    }
}
