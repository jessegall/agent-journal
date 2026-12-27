<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Resolvers;

use App\Engine\Actors\CurrentActor;
use App\Engine\Options\Option;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Terminals\Data\ConnectLineData;
use Domain\Terminals\Models\Machine;
use Domain\Terminals\Support\MachineAddress;
use Override;
use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;

/**
 * Reads the newest line of the viewer that no machine used yet.
 *
 * @implements PageResolver<Option<ConnectLineData>>
 */
final readonly class MachineLineResolver implements PageResolver
{
    public function __construct(private CurrentActor $current, private MachineAddress $address) {}

    /**
     * The line at the address machines use now; none once a machine used it or its minutes are over.
     *
     * @return Option<ConnectLineData>
     */
    #[Override]
    public function resolve(): Option
    {
        return Machine::query()
            ->forActor($this->current->actor())
            ->waitingOnLine()
            ->latest('id')
            ->option()
            ->flatMap(static fn (Machine $machine): Option => $machine->oneTimeCode())
            ->map($this->lineOf(...));
    }

    /**
     * The command with the code, or what the address still waits on.
     */
    private function lineOf(string $code): ConnectLineData
    {
        try {
            $command = $this->address->site()->command($code);
        } catch (ServiceUnavailableHttpException $exception) {
            return ConnectLineData::from(['notice' => $exception->getMessage()]);
        }

        return ConnectLineData::from(['command' => $command]);
    }
}
