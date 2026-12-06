<?php

declare(strict_types=1);

namespace App\Setups\Commands\ChooseSetupAction;

use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Setups\SetupRunResolver;
use App\Setups\Models\SetupRun;
use App\Setups\SetupCatalogue;
use App\Support\Resolver\Attributes\Locked;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Contracts\RecordResolver;
use App\Support\Resolver\Scopes\EntryValue;
use App\Support\Resolver\Scopes\IdScope;

final readonly class ChooseSetupActionHandler implements CommandHandler
{
    /**
     * @param  SetupRunResolver<mixed> & RecordResolver<SetupRun>  $setupRun
     */
    public function __construct(
        private SetupCatalogue $setups,
        #[Locked]
        #[Scoped([new IdScope(new EntryValue('command.runId'))])]
        private SetupRunResolver&RecordResolver $setupRun,
    ) {}

    public function handle(ChooseSetupActionCommand $command): void
    {
        $run = $this->setupRun->resolve();
        $run->assertRevision($command->revision);
        $step = $this->setups->find($run->setup_key)->step($run->step_key);
        $destination = $step->destinationOf($command->choice);
        $run->enter($destination);
    }
}
