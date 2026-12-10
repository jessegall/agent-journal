<?php

declare(strict_types=1);

namespace App\Http\Sharing;

use App\Domains\Contracts\DomainAvailability;
use App\Domains\DomainEntry;
use App\Domains\DomainRegistry;
use App\Http\Pages\AppContext\Contracts\SharedPageDataProvider;
use Illuminate\Contracts\Container\Container;

/**
 * The shell props of this request, made from each registered source.
 *
 * @deprecated
 */
final readonly class ShellPropsBuilder
{
    public function __construct(
        private ShellPropsRegistry $registry,
        private Container $container,
        private DomainRegistry $domains,
        private DomainAvailability $availability,
    ) {}

    /**
     * Every source's props, by name.
     *
     * @return array<string, mixed>
     */
    public function props(): array
    {
        $running = array_filter($this->registry->sources(), $this->isOwnerOn(...));
        $sources = array_map($this->make(...), $running);

        $props = array_map($this->propsOf(...), $sources);

        return array_merge([], ...$props);
    }

    /**
     * Whether the domain that adds the source is on; a core source always is.
     *
     * @param  class-string<SharedPageDataProvider>  $source
     */
    private function isOwnerOn(string $source): bool
    {
        $owner = $this->domains->ownerOfClass($source);

        return $owner->map(fn (DomainEntry $domain) => $this->availability->isEnabled($domain->name))->getOrElse(true);
    }

    /**
     * @param  class-string<SharedPageDataProvider>  $source
     */
    private function make(string $source): SharedPageDataProvider
    {
        return $this->container->make($source);
    }

    /**
     * @return array<string, mixed>
     */
    private function propsOf(SharedPageDataProvider $source): array
    {
        return $source->props();
    }
}
