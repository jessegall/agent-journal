<?php

declare(strict_types=1);

namespace App\Scripts\Commands\CancelScriptTest;

use App\Bus\Contracts\CommandHandler;
use App\Profiles\Exceptions\ProfileDraftRefused;
use App\Resolvers\Scripts\ScriptTestRunResolver;
use App\Scripts\Models\ScriptTestRun;
use App\Support\Resolver\Attributes\Locked;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Contracts\RecordResolver;
use App\Support\Resolver\Scopes\EntryValue;
use App\Support\Resolver\Scopes\IdScope;

#[Scoped(ScriptTestRun::class, [new IdScope(new EntryValue('command.runId'))])]
final readonly class CancelScriptTestHandler implements CommandHandler
{
    /**
     * @param  ScriptTestRunResolver<ScriptTestRun> & RecordResolver<ScriptTestRun>  $scriptTestRun
     */
    public function __construct(
        #[Locked]
        private ScriptTestRunResolver&RecordResolver $scriptTestRun
    ) {}

    public function handle(CancelScriptTestCommand $command): void
    {
        $run = $this->scriptTestRun->resolve();

        if (! $run->profile_key->equals($command->profile)) {
            throw ProfileDraftRefused::invalidScenario();
        }

        $run->cancel();
    }
}
