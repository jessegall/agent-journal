<?php

declare(strict_types=1);

namespace App\Setups\Commands\RestartSetup;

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

#[Scoped(SetupRun::class, [new IdScope(new EntryValue('command.runId'))])]
final readonly class RestartSetupHandler implements CommandHandler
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

    public function handle(RestartSetupCommand $command): void
    {
        $run = $this->setupRun->resolve();
        $run->assertRevision($command->revision);
        $firstStep = $this->setups->find($run->setup_key)->firstStep();
        $run->restart($firstStep->key);
    }
}
