<?php

declare(strict_types=1);

namespace App\Scripts\Commands\CancelScriptTest;

use App\Bus\Contracts\CommandHandler;
use App\Profiles\Exceptions\ProfileDraftRefused;
use App\Resolvers\Scripts\ScriptTestRunResolver;
use App\Scripts\Models\ScriptTestRun;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Locked;
use App\Support\Resolver\Attributes\ResolvesAs;
use App\Support\Resolver\ModelResolver;

final readonly class CancelScriptTestHandler implements CommandHandler
{
    /**
     * @param  ScriptTestRunResolver<ScriptTestRun>  $run
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[ResolvesAs(ModelResolver::ONE), Bind('runId'), Locked]
        private ScriptTestRunResolver $run,

    ) {}

    public function handle(CancelScriptTestCommand $command): void
    {
        $run = $this->run->resolve();

        if (! $run->profile_key->equals($command->profile)) {
            throw ProfileDraftRefused::invalidScenario();
        }

        $run->cancel();
    }
}
