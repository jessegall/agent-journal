<?php

declare(strict_types=1);

namespace Tests\Fixtures\ApiModelReturns;

use App\Engine\Domains\Contracts\DomainApi;
use App\Engine\Options\Option;
use Illuminate\Pagination\LengthAwarePaginator;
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

    /**
     * One page of the lamps.
     *
     * @return LengthAwarePaginator<int, Lamp>
     */
    public function paginator(int $size): LengthAwarePaginator
    {
        return Lamp::query()->paginate($size);
    }

    /**
     * The lamp of the id as it is sent out.
     */
    public function resourceOf(string $id): LampResource
    {
        return Lamp::query()->findOrFail($id)->asResource();
    }

    /**
     * The lamp of the id, for this class alone.
     */
    private function lampOf(string $id): Lamp
    {
        return Lamp::query()->findOrFail($id);
    }
}
