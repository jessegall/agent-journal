<?php

declare(strict_types=1);

namespace Domain\Profiles\Commands\CancelScriptTest;

use App\Bus\Contracts\CommandHandler;
use Domain\Scripts\Exceptions\ScriptInputRefused;
use Domain\Scripts\Resolvers\ScriptTestRunResolver;
use Domain\Scripts\Models\ScriptTestRun;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;

final readonly class CancelScriptTestHandler implements CommandHandler
{
    /**
     * @param  ScriptTestRunResolver<ScriptTestRun>  $run
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind, Lock]
        private ScriptTestRunResolver $run,

    ) {}

    public function handle(CancelScriptTestCommand $command): void
    {
        $run = $this->run->resolve();

        if ($run->profile_key !== $command->profile->key) {
            throw ScriptInputRefused::invalidScenario();
        }

        $run->cancel();
    }
}
