<?php

declare(strict_types=1);

namespace App\Setups\Commands\ConfirmSetupFolder;

use App\Bus\Attributes\AtomicChildren;
use App\Bus\Contracts\CommandHandler;
use App\Projects\Commands\ConfirmProjectExportAttempt\ConfirmProjectExportAttemptCommand;
use App\Resolvers\Setups\SetupRunResolver;
use App\Setups\Models\SetupRun;
use App\Setups\SetupCatalogue;
use App\Support\Resolver\Attributes\Locked;
use App\Support\Resolver\Attributes\ResolvesAs;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\Scopes\EntryValue;
use App\Support\Resolver\Scopes\IdScope;
use Generator;

#[AtomicChildren('The folder becomes a project in the transaction that moves the run on.')]
#[Scoped(SetupRun::class, [new IdScope(new EntryValue('command.runId'))])]
final readonly class ConfirmSetupFolderHandler implements CommandHandler
{
    /**
     * @param  SetupRunResolver<SetupRun>  $setupRun
     */
    public function __construct(
        private SetupCatalogue $setups,
        #[Locked]
        #[ResolvesAs(ModelResolver::ONE)]
        private SetupRunResolver $setupRun,
    ) {}

    /**
     * @return Generator<int, ConfirmProjectExportAttemptCommand, string, void>
     */
    public function handle(ConfirmSetupFolderCommand $command): Generator
    {
        $run = $this->setupRun->resolve();
        $run->assertRevision($command->revision);
        $step = $this->setups->find($run->setup_key)->step($run->step_key);
        $destination = $step->destinationAfter(ConfirmSetupFolderCommand::CONNECTED);

        yield new ConfirmProjectExportAttemptCommand($run->awaitedRequestId());

        $run->enter($destination);
    }
}
