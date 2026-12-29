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
    private const int MOST = 500;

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
            ->limit(self::MOST);
    }

    /**
     * The machines quiet for ten minutes or longer.
     */
    public static function quiet(): self
    {
        return self::all()->whereBounded(static fn (ModelQuery $query): ModelQuery => $query->quietForAWhile())
            ->limit(self::MOST);
    }

    /**
     * Gives each machine with its room.
     */
    public function withRoom(): self
    {
        return $this->loading(static fn (ModelQuery $query): ModelQuery => $query->afterQuery(
            static fn (Collection $machines) => app(MachineRoomLoader::class)->load($machines),
        ));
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
}
