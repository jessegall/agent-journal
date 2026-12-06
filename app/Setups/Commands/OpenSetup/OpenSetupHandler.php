<?php

declare(strict_types=1);

namespace App\Setups\Commands\OpenSetup;

use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Setups\SetupRunResolver;
use App\Setups\Models\SetupRun;
use App\Support\Resolver\Attributes\Locked;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Contracts\RecordResolver;
use App\Support\Resolver\Scopes\EntryValue;
use App\Support\Resolver\Scopes\IdScope;

final readonly class OpenSetupHandler implements CommandHandler
{
    /**
     * @param  SetupRunResolver<mixed> & RecordResolver<SetupRun>  $setupRun
     */
    public function __construct(
        #[Locked]
        #[Scoped([new IdScope(new EntryValue('command.runId'))])]
        private SetupRunResolver&RecordResolver $setupRun
    ) {}

    public function handle(OpenSetupCommand $command): void
    {
        $run = $this->setupRun->resolve();
        $run->assertRevision($command->revision);
        $run->open();
    }
}
