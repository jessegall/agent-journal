<?php

declare(strict_types=1);

namespace App\Setups\Commands\ChooseSetupAction;

use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Setups\SetupRunResolver;
use App\Setups\Models\SetupRun;
use App\Setups\SetupCatalogue;
use App\Support\Resolver\Attributes\Locked;
use App\Support\Resolver\Attributes\ResolvesAs;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\Scopes\EntryValue;
use App\Support\Resolver\Scopes\IdScope;

// ----------[ Resolver Scopes ]----------

#[Scoped(SetupRun::class, [
    new IdScope(new EntryValue('command.runId')),
])]

// ----------[ Class ]----------

final readonly class ChooseSetupActionHandler implements CommandHandler
{
    /**
     * @param  SetupRunResolver<SetupRun>  $run
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[ResolvesAs(ModelResolver::ONE), Locked]
        private SetupRunResolver $run,

        // ----------[ Dependencies ]----------

        private SetupCatalogue $setups,

    ) {}

    public function handle(ChooseSetupActionCommand $command): void
    {
        $run = $this->run->resolve();
        $run->assertRevision($command->revision);
        $step = $this->setups->find($run->setup_key)->step($run->step_key);
        $destination = $step->destinationOf($command->choice);
        $run->enter($destination);
    }
}
