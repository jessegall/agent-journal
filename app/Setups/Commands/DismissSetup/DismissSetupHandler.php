<?php

declare(strict_types=1);

namespace App\Setups\Commands\DismissSetup;

use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Setups\SetupRunResolver;
use App\Setups\Models\SetupRun;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Locked;
use App\Support\Resolver\Attributes\ResolvesAs;
use App\Support\Resolver\ModelResolver;

final readonly class DismissSetupHandler implements CommandHandler
{
    /**
     * @param  SetupRunResolver<SetupRun>  $run
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[ResolvesAs(ModelResolver::ONE), Bind('runId'), Locked]
        private SetupRunResolver $run,

    ) {}

    public function handle(DismissSetupCommand $command): void
    {
        $run = $this->run->resolve();
        $run->assertRevision($command->revision);
        $run->dismiss();
    }
}
