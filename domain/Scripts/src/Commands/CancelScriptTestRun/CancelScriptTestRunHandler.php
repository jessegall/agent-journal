<?php

declare(strict_types=1);

namespace Domain\Scripts\Commands\CancelScriptTestRun;

use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use Domain\Scripts\Commands\Support\ScriptCommandHandler;
use Domain\Scripts\Models\ScriptTestRun;
use Domain\Scripts\Resolvers\ScriptTestRunResolver;

/**
 * Makes the one change of the script test run its command names.
 */
final readonly class CancelScriptTestRunHandler extends ScriptCommandHandler
{
    /**
     * @param  ScriptTestRunResolver<ScriptTestRun>  $run
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind, Lock]
        private ScriptTestRunResolver $run,

    ) {}

    public function handle(CancelScriptTestRunCommand $command): void
    {
        $run = $this->run->resolve();

        $run->cancel();
    }
}
