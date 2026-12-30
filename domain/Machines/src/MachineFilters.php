<?php

declare(strict_types=1);

namespace Domain\Machines;

use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\ResourceFilters;
use Domain\Machines\Models\Machine;
use Domain\Machines\Support\MachineRoomLoader;
use Illuminate\Support\Collection;
use Override;
use SensitiveParameter;

/**
 * Which machines to read.
 *
 * @extends ResourceFilters<Machine>
 */
final readonly class MachineFilters extends ResourceFilters
{
    /**
     * The most machines one read gives.
     */
    private const int MACHINE_LIMIT = 500;

    /**
     * By name, then by age.
     */
    #[Override]
    protected function inDefaultOrder(): static
    {
        return $this->inOrder(static fn (ModelQuery $query): ModelQuery => $query->orderBy('name')->orderBy('id'));
    }

    /**
     * The machines of the user.
     */
    public static function forUser(string $userId): self
    {
        return self::all()->whereBounded(static fn (ModelQuery $query): ModelQuery => $query->forActorId($userId))
            ->limit(self::MACHINE_LIMIT);
    }

    /**
     * The machines quiet for ten minutes or longer.
     */
    public static function quiet(): self
    {
        return self::all()->whereBounded(static fn (ModelQuery $query): ModelQuery => $query->quietForAWhile())
            ->limit(self::MACHINE_LIMIT);
    }

    /**
     * Gives each machine with its room.
     */
    public function withRoom(): self
    {
        return $this->loading(self::thenLoadRoom(...));
    }

    /**
     * Only those that completed their connection.
     */
    public function connected(): self
    {
        return $this->where(static fn (ModelQuery $query): ModelQuery => $query->connected());
    }

    /**
     * Only those whose last contact still permits new work.
     */
    public function online(): self
    {
        return $this->where(static fn (ModelQuery $query): ModelQuery => $query->where('seen_until', '>', now()));
    }

    /**
     * Only those with a current lease that is not contested.
     */
    public function takingWork(): self
    {
        return $this->where(static fn (ModelQuery $query): ModelQuery => $query->takingWork());
    }

    /**
     * Only the ones with this name.
     */
    public function named(string $name): self
    {
        return $this->where(static fn (ModelQuery $query): ModelQuery => $query->where('name', $name));
    }

    /**
     * Only the one whose key has this digest.
     */
    public function withKeyDigest(#[SensitiveParameter] string $digest): self
    {
        return $this->where(static fn (ModelQuery $query): ModelQuery => $query->where('key_digest', $digest));
    }

    /**
     * Loads the room of the machines once they are read.
     *
     * @param  ModelQuery<Machine>  $query
     * @return ModelQuery<Machine>
     */
    private static function thenLoadRoom(ModelQuery $query): ModelQuery
    {
        return $query->afterQuery(self::loadRoom(...));
    }

    /**
     * Gives each of the machines its room.
     *
     * @param  Collection<int, Machine>  $machines
     */
    private static function loadRoom(Collection $machines): void
    {
        app(MachineRoomLoader::class)->load($machines);
    }
}
