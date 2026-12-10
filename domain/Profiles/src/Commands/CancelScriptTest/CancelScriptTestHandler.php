<?php

declare(strict_types=1);

namespace Domain\Profiles\Commands\CancelScriptTest;

use App\Deprecated\Bus\Attributes\Atomic;
use App\Deprecated\Support\Resolver\Attributes\Lock;
use Domain\Profiles\Commands\Support\ProfileCommandHandler;
use Domain\Scripts\Commands\CancelScriptTestRun\CancelScriptTestRunCommand;
use Domain\Scripts\Exceptions\ScriptInputRefused;
use Domain\Scripts\Models\ScriptTestRun;
use Domain\Scripts\Resolvers\ScriptTestRunResolver;
use Generator;

/**
 * @deprecated
 */
#[Atomic]
final readonly class CancelScriptTestHandler extends ProfileCommandHandler
{
    /**
     * @param  ScriptTestRunResolver<ScriptTestRun>  $run
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock]
        private ScriptTestRunResolver $run,

    ) {}

    /**
     * @return Generator<int, CancelScriptTestRunCommand, mixed, void>
     */
    public function handle(CancelScriptTestCommand $command): Generator
    {
        $run = $this->run->byId($command->runId)->resolve();

        if ($this->belongsToDifferentProfile($run, $command)) {
            throw ScriptInputRefused::invalidScenario();
        }

        yield new CancelScriptTestRunCommand($run->id);
    }

    private function belongsToDifferentProfile(
        ScriptTestRun $run,
        CancelScriptTestCommand $command,
    ): bool {
        return $run->source_key !== $command->profile->key;
    }
}
