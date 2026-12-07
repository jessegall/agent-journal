<?php

declare(strict_types=1);

namespace App\Scripts\Commands\CancelScriptTestRun;

use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Scripts\ScriptTestRunResolver;
use App\Scripts\Models\ScriptTestRun;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;

/**
 * Makes the one change of the script test run its command names.
 */
final readonly class CancelScriptTestRunHandler implements CommandHandler
{
    /**
     * @param  ScriptTestRunResolver<ScriptTestRun>  $run
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind('scriptTestRunId'), Lock]
        private ScriptTestRunResolver $run,

    ) {}

    public function handle(CancelScriptTestRunCommand $command): void
    {
        $scriptTestRun = $this->run->resolve();
        $scriptTestRun->cancel();
    }
}
