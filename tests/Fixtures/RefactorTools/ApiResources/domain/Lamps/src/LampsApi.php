<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\ApiResources\domain\Lamps\src;

use App\Engine\Domains\Contracts\DomainApi;
use App\Engine\Options\Option;
use Illuminate\Support\Collection;

/**
 * The lamps domain as other domains reach it.
 */
final class LampsApi implements DomainApi
{
    /**
     * The lamp of the id.
     *
     * @return Option<Lamp>
     */
    public function find(string $id): Option
    {
        return Lamp::query()->whereKey($id)->option();
    }

    /**
     * The lamp of the id; refused when there is none.
     */
    public function findOrFail(string $id): Lamp
    {
        return $this->find($id)->getOrThrow(new \RuntimeException());
    }

    /**
     * Every lamp.
     *
     * @return Collection<int, Lamp>
     */
    public function all(): Collection
    {
        return Lamp::query()->get()->toBase();
    }

    /**
     * The brightest lamp.
     */
    public function brightest(): Lamp
    {
        return Lamp::query()->firstOrFail();
    }
}
