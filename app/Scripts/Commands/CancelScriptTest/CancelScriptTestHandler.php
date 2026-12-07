<?php

declare(strict_types=1);

namespace App\Scripts\Commands\CancelScriptTest;

use App\Bus\Attributes\Atomic;
use App\Bus\Contracts\CommandHandler;
use App\Profiles\Exceptions\ProfileDraftRefused;
use App\Resolvers\Scripts\ScriptTestRunResolver;
use App\Scripts\Commands\CancelScriptTestRun\CancelScriptTestRunCommand;
use App\Scripts\Models\ScriptTestRun;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use Generator;

#[Atomic]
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

    /**
     * @return Generator<int, CancelScriptTestRunCommand, mixed, void>
     */
    public function handle(CancelScriptTestCommand $command): Generator
    {
        $run = $this->run->resolve();

        if (! $run->profile_key->equals($command->profile)) {
            throw ProfileDraftRefused::invalidScenario();
        }

        yield new CancelScriptTestRunCommand($run->id);
    }
}
