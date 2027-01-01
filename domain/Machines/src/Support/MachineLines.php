<?php

declare(strict_types=1);

namespace Domain\Machines\Support;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\PageActionData;
use App\Http\Support\SizeWords;
use Domain\Machines\Commands\ApproveMachine\ApproveMachineCommand;
use Domain\Machines\Commands\OfferProcessLine\OfferProcessLineCommand;
use Domain\Machines\Data\ConnectLineData;
use Domain\Machines\Data\MachineLinesData;
use Domain\Machines\Data\MachineProgramWaitData;
use Domain\Machines\Data\MachineRequestData;
use Domain\Machines\Enums\MachineProgramState;
use Domain\Machines\Exceptions\MachineRefused;
use Domain\Machines\Models\Machine;
use Domain\Machines\Models\MachineKeys;
use Domain\Machines\Models\MachineLineRequest;
use Domain\Machines\Models\MachineOffer;
use Domain\Machines\Models\MachineProgram;
use Domain\Machines\Resources\MachineResource;
use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;

/**
 * What waits for a machine: the lines the viewer asked for and the request one of them got.
 */
final readonly class MachineLines
{
    public function __construct(
        private CurrentActor $current,
        private MachineAddress $address,
        private ProcessLine $processLine,
        private FourWords $words,
        private ProgramDownload $download,
        private ConnectDoors $doors,
    ) {}

    /**
     * The lines and the request of a new machine.
     */
    public function ofNew(): MachineLinesData
    {
        $hosting = Machine::query()
            ->forActor($this->current->actor())
            ->waitingOnLine()
            ->whereNull('key_digest')
            ->whereNull('process_key_digest')
            ->latest('id')
            ->option();

        $offer = MachineOffer::query()
            ->forActor($this->current->actor())
            ->open()
            ->whereNull('machine_id')
            ->latest('id')
            ->option();

        return $this->linesOf($hosting, $offer, $this->waitOf(new None()));
    }

    /**
     * The lines and the request of the machine.
     */
    public function of(MachineResource $machine): MachineLinesData
    {
        $hosting = Machine::query()->whereKey($machine->id)->waitingOnLine()->option();

        $offer = MachineOffer::query()
            ->forActor($this->current->actor())
            ->open()
            ->where('machine_id', $machine->id)
            ->latest('id')
            ->option();

        return $this->linesOf($hosting, $offer, $this->waitOf(new Some($machine->id)));
    }

    /**
     * The line of today, the line for runs until a machine answered it, and then that machine's request.
     *
     * @param  Option<Machine>  $hosting
     * @param  Option<MachineOffer>  $offer
     * @param  Option<MachineProgramWaitData>  $program
     * @return MachineLinesData
     */
    private function linesOf(
        Option $hosting = new None(),
        Option $offer = new None(),
        Option $program = new None(),
    ): MachineLinesData {
        $waiting = $offer->filter(static fn (MachineOffer $found): bool => $found->key_digest->isEmpty());

        return MachineLinesData::from([
            'hostsAgents' => $hosting->flatMap(static fn (Machine $machine): Option => $machine->oneTimeCode())
                ->map($this->hostingLineOf(...)),
            'runsProcesses' => $waiting->map($this->runsLineOf(...)),
            'request' => $offer->flatMap($this->requestOf(...)),
            'program' => $program,
        ]);
    }

    /**
     * How the viewer's press for this machine, or a new one, waits for the program; none without such a press.
     *
     * @param  Option<string>  $machineId
     * @return Option<MachineProgramWaitData>
     */
    private function waitOf(Option $machineId = new None()): Option
    {
        $waiting = MachineLineRequest::query()->forActor($this->current->actor())->forLine($machineId)->exists();

        return Option::when($waiting, fn (): MachineProgramWaitData => $this->stateOfWait($machineId));
    }

    /**
     * Getting the program while the journal still tries, else what went wrong with a button that presses again.
     *
     * @param  Option<string>  $machineId
     * @return MachineProgramWaitData
     */
    private function stateOfWait(Option $machineId = new None()): MachineProgramWaitData
    {
        $version = $this->download->version();
        $program = MachineProgram::query()->where('version', $version)->option();
        $state = $program->map(static fn (MachineProgram $found): MachineProgramState => $found->state);

        if ($state->getOrElse(MachineProgramState::Fetching) === MachineProgramState::Fetching) {
            return MachineProgramWaitData::from(['text' => __('machines.program.getting')]);
        }

        return MachineProgramWaitData::from([
            'text' => $this->failureOf($state->get()),
            'retry' => $this->retryOf($machineId),
        ]);
    }

    /**
     * That the program did not come, or what keeps the line from being made now that it did.
     */
    private function failureOf(MachineProgramState $state): string
    {
        if ($state === MachineProgramState::Kept) {
            try {
                $this->doors->lineSite();
            } catch (MachineRefused $refused) {
                return $refused->getMessage();
            }
        }

        return __('machines.program.failed');
    }

    /**
     * The same press once more.
     *
     * @param  Option<string>  $machineId
     * @return PageActionData
     */
    private function retryOf(Option $machineId = new None()): PageActionData
    {
        $label = __('machines.retry');

        foreach ($machineId as $id) {
            return PageActionData::ofCommand($label, OfferProcessLineCommand::class, $id);
        }

        return PageActionData::post($label, ReaderActionAddress::withoutRecord(OfferProcessLineCommand::class));
    }

    /**
     * The command with the code, or what the address still waits on.
     */
    private function hostingLineOf(string $code): ConnectLineData
    {
        try {
            $command = $this->address->site()->command($code);
        } catch (ServiceUnavailableHttpException $exception) {
            return ConnectLineData::from(['notice' => $exception->getMessage()]);
        }

        return ConnectLineData::from(['command' => $command]);
    }

    /**
     * The command that runs the script of the line.
     */
    private function runsLineOf(MachineOffer $offer): ConnectLineData
    {
        return ConnectLineData::from(['command' => $this->processLine->commandOf($offer)]);
    }

    /**
     * The machine that answered the line, with the words to compare; none before one did.
     *
     * @param  MachineOffer  $offer
     * @return Option<MachineRequestData>
     */
    private function requestOf(MachineOffer $offer): Option
    {
        $keys = MachineKeys::kept();

        if ($offer->key_digest->isEmpty() || $keys->isEmpty()) {
            return new None();
        }

        $key = $offer->key_digest->get();
        $words = $this->words->of($keys->get()->journal_key_digest, $key, $offer->id);

        $approve = PageActionData::ofCommand(
            __('machines.own_machine'),
            ApproveMachineCommand::class,
            $offer->id,
            ['key' => $key],
        );

        return new Some(MachineRequestData::from([
            'name' => $offer->name,
            'words' => $words,
            'from' => $offer->caller,
            'allowed' => __('machines.allowed', [
                'places' => __('machines.places', ['places' => $offer->places->getOrElse(0)]),
                'memory' => SizeWords::of($offer->memory_bytes->getOrElse(0)),
                'disk' => SizeWords::of($offer->disk_bytes->getOrElse(0)),
            ]),
            'approve' => $approve,
        ]));
    }
}
