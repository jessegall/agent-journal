<?php

declare(strict_types=1);

namespace App\Http\Support;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Options\Option;
use App\Http\Dto\ListedIntegration;
use App\Http\Pages\Contracts\ListedServiceSource;

/**
 * Reads the outside services the enabled domains keep themselves.
 */
final readonly class ListedServiceReader
{
    public function __construct(private Journal $journal) {}

    /**
     * Those the user may see.
     *
     * @return list<ListedIntegration>
     */
    public function all(): array
    {
        $services = [];

        foreach ($this->sources() as $source) {
            $services = [...$services, ...$source->services()];
        }

        return $services;
    }

    /**
     * The one with the key; none when no domain has it or the user may not see it.
     *
     * @param  string  $key
     * @return Option<ListedIntegration>
     */
    public function find(string $key): Option
    {
        $found = array_find($this->all(), static fn (ListedIntegration $service): bool => $service->key === $key);

        return Option::fromValue($found);
    }

    /**
     * Where the service with the key comes from; none when no domain has it or the user may not see it.
     *
     * @param  string  $key
     * @return Option<ListedServiceSource>
     */
    public function sourceOf(string $key): Option
    {
        $found = array_find($this->sources(), static fn (ListedServiceSource $source): bool => $source->has($key));

        return Option::fromValue($found);
    }

    /**
     * The events after which any of them is read again.
     *
     * @return list<class-string<BusMessage>>
     */
    public function reloadSignals(): array
    {
        $signals = [];

        foreach ($this->sources() as $source) {
            $signals = [...$signals, ...$source->reloadSignals()];
        }

        return array_values(array_unique($signals));
    }

    /**
     * Where the services come from.
     *
     * @return list<ListedServiceSource>
     */
    private function sources(): array
    {
        return $this->journal->extensions()->implementing(ListedServiceSource::class)->make();
    }
}
