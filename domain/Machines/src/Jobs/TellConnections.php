<?php

declare(strict_types=1);

namespace Domain\Machines\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Carbon\CarbonInterface;
use Domain\Machines\Commands\RaiseServiceRevision\RaiseServiceRevisionCommand;
use Domain\Machines\Data\YesData;
use Domain\Machines\Enums\SignedRequest;
use Domain\Machines\Models\Machine;
use Domain\Machines\Models\MachineKeys;
use Domain\Machines\Support\ConnectionService;
use Domain\Machines\Support\OrderKey;
use Domain\Machines\Support\ServiceState;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Carbon;
use Spatie\LaravelData\Optional;

/**
 * Sends the connection service the whole state, and after it the signed yes of one machine. A journal without its keys
 * sends nothing.
 */
final class TellConnections implements BusMessage, ShouldQueue
{
    use InteractsWithQueue;

    /**
     * How long is waited before the next try while the service cannot be reached.
     */
    private const array WAITS = [1, 2, 4, 8, 16, 30];

    /**
     * @param  bool  $isClosed  whether every door is closed whatever the settings say
     * @param  Option<string>  $yesFor  the machine whose yes follows the state
     */
    public function __construct(public readonly bool $isClosed = false, public readonly Option $yesFor = new None()) {}

    /**
     * Raises the revision first, then reads, so what is sent last is never the oldest.
     */
    public function handle(CommandBus $commands, ConnectionService $service, ServiceState $state, OrderKey $key): void
    {
        if (MachineKeys::kept()->isEmpty()) {
            return;
        }

        $commands->dispatch(new RaiseServiceRevisionCommand());

        try {
            $service->tell($state->read($this->isClosed));

            foreach ($this->yesFor as $machineId) {
                $this->passYes($machineId, $service, $key);
            }
        } catch (ConnectionException|RequestException) {
            $this->release(self::WAITS[min($this->attempts(), count(self::WAITS)) - 1] ?? 1);
        }
    }

    /**
     * For ten minutes it is tried again; what is missed comes with the state the service asks for at its start.
     */
    public function retryUntil(): CarbonInterface
    {
        return now()->addMinutes(10);
    }

    /**
     * Signs the yes of the machine from what is kept of it, which gives the same bytes each time, and passes it on.
     */
    private function passYes(string $machineId, ConnectionService $service, OrderKey $key): void
    {
        foreach (Machine::query()->runningProcesses()->whereKey($machineId)->option() as $machine) {
            $namesOwner = $machine->protocol->getOrElse(1) >= 2;

            $yes = YesData::from([
                'machine' => $machine->id,
                'meeting' => $machine->process_meeting_id->get(),
                'key' => $machine->process_key_digest->get(),
                'signedAt' => Carbon::parse($machine->process_allowed_at->get())->getTimestamp(),
                'owner' => $namesOwner ? $machine->actor_id : Optional::create(),
            ]);

            $service->passYes($machine->id, $key->sign(SignedRequest::Yes, $yes));
        }
    }
}
