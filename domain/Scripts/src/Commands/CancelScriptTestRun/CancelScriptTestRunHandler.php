<?php

declare(strict_types=1);

namespace Domain\Scripts\Commands\CancelScriptTestRun;

use App\Deprecated\Support\Resolver\Attributes\Lock;
use Domain\Scripts\Commands\Support\ScriptCommandHandler;
use Domain\Scripts\Models\ScriptTestRun;
use Domain\Scripts\Resolvers\ScriptTestRunResolver;

/**
 * Makes the one change of the script test run its command names.
 *
 * @deprecated
 */
final readonly class CancelScriptTestRunHandler extends ScriptCommandHandler
{
    /**
     * @param  ScriptTestRunResolver<ScriptTestRun>  $run
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock]
        private ScriptTestRunResolver $run,

    ) {}

    public function handle(CancelScriptTestRunCommand $command): void
    {
        $run = $this->run->byId($command->runId)->resolve();

        $run->cancel();
    }
}
