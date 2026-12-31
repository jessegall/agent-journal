<?php

declare(strict_types=1);

namespace Tests\Engine\Fixtures;

use App\Engine\Shell\Contracts\ProcessLauncher;
use App\Engine\Shell\Contracts\ProcessPlaceSource;
use App\Engine\Shell\Dto\PlaceRequest;
use App\Engine\Shell\Dto\PlaceRoom;
use App\Engine\Shell\Dto\ProcessPlace;
use App\Engine\Shell\Exceptions\ProcessRefused;
use Illuminate\Container\Attributes\Singleton;
use Override;

/**
 * One made-up machine, atlas, with room for one process; every other name is refused.
 */
#[Singleton]
final class MadeUpPlaceSource implements ProcessPlaceSource
{
    public const string MACHINE = '01jmadeupmachine0000000000';

    public const string REFUSAL = 'Only Atlas takes it.';

    public MadeUpProcessLauncher $launcher;

    public function __construct()
    {
        $this->launcher = new MadeUpProcessLauncher();
    }

    #[Override]
    public function key(): string
    {
        return 'made-up';
    }

    #[Override]
    public function launcher(): ProcessLauncher
    {
        return $this->launcher;
    }

    #[Override]
    public function isAway(string $processId): bool
    {
        return false;
    }

    #[Override]
    public function placeFor(PlaceRequest $request): ProcessPlace
    {
        if ($request->machine !== 'Atlas') {
            throw ProcessRefused::notReady(self::REFUSAL);
        }

        return new ProcessPlace('owner-line', self::MACHINE);
    }

    #[Override]
    public function rooms(array $machineIds): array
    {
        return [new PlaceRoom(self::MACHINE, 1)];
    }
}
