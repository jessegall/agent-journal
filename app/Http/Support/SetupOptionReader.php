<?php

declare(strict_types=1);

namespace App\Http\Support;

use App\Engine\Domains\DomainRegistry;
use App\Http\Pages\Setups\Contracts\SetupOptionProvider;
use App\Http\Pages\Setups\Data\SetupOptionData;
use Illuminate\Contracts\Container\Container;

/**
 * Reads the ways to connect a project from every domain that offers one.
 */
final readonly class SetupOptionReader
{
    public function __construct(private DomainRegistry $domains, private Container $container) {}

    /**
     * The card of every way to connect a project, in the order the domains are enabled.
     *
     * @return list<SetupOptionData>
     */
    public function options(): array
    {
        $options = [];

        foreach ($this->domains->providing(SetupOptionProvider::class) as $domain) {
            foreach ($domain->setupOptions() as $class) {
                $options[] = $this->container->make($class)->option();
            }
        }

        return $options;
    }
}
