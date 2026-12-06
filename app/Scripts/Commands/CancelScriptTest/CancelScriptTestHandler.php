<?php

declare(strict_types=1);

namespace App\Scripts\Commands\CancelScriptTest;

use App\Bus\Contracts\CommandHandler;
use App\Profiles\Exceptions\ProfileDraftRefused;
use App\Scripts\Models\ScriptTestRun;

final readonly class CancelScriptTestHandler implements CommandHandler
{
    public function handle(CancelScriptTestCommand $command): void
    {
        $run = ScriptTestRun::locked()->findOrFail($command->runId);

        if (! $run->profile_key->equals($command->profile)) {
            throw ProfileDraftRefused::invalidScenario();
        }

        $run->cancel();
    }
}
