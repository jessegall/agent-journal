<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Engine\Domains\DomainRegistry;
use App\Engine\DomainSwitches\SwitchedOffDomainReader;
use App\Engine\Reflection\Contracts\ReflectorFactory;
use Illuminate\Filesystem\Filesystem;
use Psr\Log\NullLogger;

/**
 * For a test of what still works while an optional domain is gone.
 */
trait LeavesOutDomains
{
    /**
     * The domains of the journal without the one given.
     *
     * @param  class-string  $left
     */
    protected function domainsWithout(string $left): DomainRegistry
    {
        $running = array_map(get_class(...), $this->app->make(DomainRegistry::class)->domains());

        return new DomainRegistry(
            array_values(array_diff($running, [$left])),
            new Filesystem(),
            __DIR__.'/../Engine/Fixtures/NoCoreDomains',
            $this->app->make(ReflectorFactory::class),
            $this->app->make(SwitchedOffDomainReader::class),
            new NullLogger(),
        );
    }
}
