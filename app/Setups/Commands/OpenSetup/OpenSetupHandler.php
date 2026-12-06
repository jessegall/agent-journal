<?php

declare(strict_types=1);

namespace App\Setups\Commands\OpenSetup;

use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Setups\SetupRunResolver;
use App\Setups\Models\SetupRun;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Locked;

final readonly class OpenSetupHandler implements CommandHandler
{
    /**
     * @param  SetupRunResolver<SetupRun>  $run
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind('runId'), Locked]
        private SetupRunResolver $run,

    ) {}

    public function handle(OpenSetupCommand $command): void
    {
        $run = $this->run->resolve();
        $run->assertRevision($command->revision);
        $run->open();
    }
}
