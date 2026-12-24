<?php

declare(strict_types=1);

namespace Tests\Fixtures\ApiMethods;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\ById;
use App\Engine\Domains\Contracts\DomainApi;
use App\Engine\Domains\Contracts\ResultFormat;
use App\Engine\Options\Option;

/**
 * An API with every shape a method may have, and with each way around them.
 */
final readonly class LampsApi implements DomainApi
{
    public function __construct(private CommandBus $commands, private LampReader $reader) {}

    public function findMany(LampFilters $filters, ResultFormat $format = new ById()): mixed
    {
        return $format->read($filters, Lamp::query(), static fn (Lamp $lamp): mixed => $lamp->asResource());
    }

    public function findFirst(LampFilters $filters): Option
    {
        return Option::fromValue($this->findMany($filters)->first());
    }

    public function findById(string $id): Option
    {
        return Lamp::findById($id);
    }

    public function findManyById(array $ids): array
    {
        return $this->findMany(LampFilters::all()->only($ids));
    }

    public function bulbExists(BulbFilters $filters): bool
    {
        return $filters->matchesAnyOf(Bulb::query());
    }

    public function light(string $lampId): void
    {
        $this->commands->dispatch(new LightLampCommand($lampId));
    }

    public function dim(string $lampId): void
    {
        $this->change($lampId);
    }

    public function findRoomIds(string $lampId): array
    {
        return Lamp::query()->findOrFail($lampId)->roomIds();
    }

    public function findNames(LampFilters $filters): array
    {
        return $filters->recordsOf(Lamp::query())->pluck('name')->all();
    }

    public function sharedBy(string $roomId, string $otherId): string
    {
        return $this->reader->lampBetween($roomId, $otherId);
    }

    public function lightAll(string $first, string $second): void
    {
        $this->commands->dispatch(new LightLampCommand($first));
        $this->commands->dispatch(new LightLampCommand($second));
    }

    public function lightNearest(string $roomId): void
    {
        $this->commands->dispatch(new LightLampCommand($this->reader->nearestTo($roomId)));
    }

    public function replaceBulb(string $lampId): void
    {
        $this->change($lampId);
    }

    private function change(string $lampId): void
    {
        $this->commands->dispatch(new DimLampCommand($lampId));
    }
}
