<?php

declare(strict_types=1);

namespace Domain\Profiles\Commands\CancelScriptTest;

use App\Bus\Contracts\CommandHandler;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use Domain\Scripts\Exceptions\ScriptInputRefused;
use Domain\Scripts\Models\ScriptTestRun;
use Domain\Scripts\Resolvers\ScriptTestRunResolver;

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

        if ($this->belongsToDifferentProfile($run, $command)) {
            throw ScriptInputRefused::invalidScenario();
        }

        $run->cancel();
    }

    private function belongsToDifferentProfile(
        \Domain\Scripts\Models\ScriptTestRun $run,
        \Domain\Profiles\Commands\CancelScriptTest\CancelScriptTestCommand $command,
    ): bool
    {
        return $run->source_key !== $command->profile->key;
    }
}
