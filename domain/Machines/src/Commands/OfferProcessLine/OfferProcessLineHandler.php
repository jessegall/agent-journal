<?php

declare(strict_types=1);

namespace Domain\Machines\Commands\OfferProcessLine;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\Command;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\StagesData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Secrets\StagedSeal;
use Domain\Machines\Contracts\SealedProgramSource;
use Domain\Machines\Dto\LineDraft;
use Domain\Machines\Dto\MadeMachineKeys;
use Domain\Machines\Dto\ScriptParts;
use Domain\Machines\Jobs\TellConnections;
use Domain\Machines\Models\Machine;
use Domain\Machines\Models\MachineKeys;
use Domain\Machines\Models\MachineLineRequest;
use Domain\Machines\Models\MachineOffer;
use Domain\Machines\Support\ConnectDoors;
use Domain\Machines\Support\MachineKeyMaker;
use Domain\Machines\Support\ProcessLine;
use Generator;
use Override;

/**
 * Makes the keys of the journal at its first line, then the line with its script.
 *
 * @implements StagesData<OfferProcessLineCommand>
 */
#[Handles(OfferProcessLineCommand::class)]
final readonly class OfferProcessLineHandler extends CommandHandler implements StagesData
{
    public function __construct(
        private MachineKeyMaker $keys,
        private SealedProgramSource $programs,
        private ConnectDoors $doors,
        private ProcessLine $line,
        private ActorNameReader $names,
    ) {}

    /**
     * The keys made and sealed before the transaction, for a journal that has none. A journal without the program asks
     * for it here, so that is not undone with the refusal of the line.
     *
     * @param  OfferProcessLineCommand  $command
     * @return StagedSeal<MadeMachineKeys>
     */
    #[Override]
    public function stagedFor(Command $command): StagedSeal
    {
        if ($this->programs->sealed()->isEmpty()) {
            $this->programs->fetchAgain();
        }

        return $this->keys->staged();
    }

    /**
     * Opens the line and gives the command to paste; none while the press waits for the program, and refused without
     * an open door.
     *
     * @param  Actor  $actor
     * @param  StagedSeal<MadeMachineKeys>  $seal
     * @param  Option<Machine>  $machine
     * @return Generator<int, TellConnections, mixed, Option<string>>
     */
    public function handle(Actor $actor, StagedSeal $seal, Option $machine = new None()): Generator
    {
        $site = $this->doors->lineSite();
        $sealed = $this->programs->sealed();

        if ($sealed->isEmpty()) {
            MachineLineRequest::keep($actor, $machine);

            return new None();
        }

        $program = $sealed->get();
        $keys = MachineKeys::keep($seal);

        foreach (MachineOffer::query()->forActor($actor)->ended()->get() as $ended) {
            $ended->delete();
        }

        $machineId = $machine->map(static fn (Machine $known): string => $known->id);

        foreach (MachineLineRequest::query()->forActor($actor)->forLine($machineId)->get() as $answered) {
            $answered->delete();
        }

        $id = new MachineOffer()->newUniqueId();

        $ownerName = $this->names->nameOf($actor->actorId());

        $parts = new ScriptParts(
            $id,
            $site,
            $program,
            $keys->journal_key_digest,
            $keys->order_key,
            $actor->actorId(),
            $ownerName,
        );

        $address = $site->fallback->getOrElse($site->origin);
        $script = $this->line->scriptOf($parts);
        $draft = new LineDraft($id, $script, $program->version, $address, $site->pin);
        $offer = MachineOffer::create($actor, $machine, $draft);

        yield new TellConnections();

        return new Some($this->line->commandOf($offer));
    }
}
