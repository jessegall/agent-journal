<?php

declare(strict_types=1);

namespace App\Http\Support;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Options\Option;
use App\Http\Dto\ListedService;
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
     * @return list<ListedService>
     */
    public function all(): array
    {
        return array_merge(...array_map(
            static fn (ListedServiceSource $source): array => $source->services(),
            $this->sources(),
        ));
    }

    /**
     * The one with the key; none when no domain has it or the user may not see it.
     *
     * @param  string  $key
     * @return Option<ListedService>
     */
    public function find(string $key): Option
    {
        return Option::fromValue(array_find(
            $this->all(),
            static fn (ListedService $service): bool => $service->key === $key,
        ));
    }

    /**
     * Where the service with the key comes from; none when no domain has it or the user may not see it.
     *
     * @param  string  $key
     * @return Option<ListedServiceSource>
     */
    public function sourceOf(string $key): Option
    {
        return Option::fromValue(array_find(
            $this->sources(),
            static fn (ListedServiceSource $source): bool => $source->has($key),
        ));
    }

    /**
     * The events after which any of them is read again.
     *
     * @return list<class-string<BusMessage>>
     */
    public function reloadSignals(): array
    {
        return array_values(array_unique(array_merge(...array_map(
            static fn (ListedServiceSource $source): array => $source->reloadSignals(),
            $this->sources(),
        ))));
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
