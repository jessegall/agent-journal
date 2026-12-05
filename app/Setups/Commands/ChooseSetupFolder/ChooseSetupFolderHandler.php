<?php

declare(strict_types=1);

namespace App\Setups\Commands\ChooseSetupFolder;

use App\Bus\Attributes\AtomicChildren;
use App\Bus\Contracts\CommandHandler;
use App\Projects\Commands\ChooseProjectFolder\ChooseProjectFolderCommand;
use App\Setups\Models\SetupRun;
use App\Setups\SetupCatalogue;
use Generator;

#[AtomicChildren('The folder is asked for in the transaction that moves the run on.')]
final readonly class ChooseSetupFolderHandler implements CommandHandler
{
    public function __construct(private SetupCatalogue $setups) {}

    /**
     * @return Generator<int, ChooseProjectFolderCommand, string, void>
     */
    public function handle(ChooseSetupFolderCommand $command): Generator
    {
        $run = SetupRun::findOfOwnerLocked($command->runId);
        $run->assertRevision($command->revision);
        $step = $this->setups->find($run->setup_key)->step($run->step_key);
        $destination = $step->destinationAfter(ChooseSetupFolderCommand::CHOSEN);

        yield new ChooseProjectFolderCommand($command->path);

        $run->enter($destination);
    }
}
