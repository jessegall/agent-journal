<?php

declare(strict_types=1);

namespace App\Scripts\Commands\CancelScriptTest;

use App\Bus\Contracts\CommandHandler;
use App\Profiles\Exceptions\ProfileDraftRefused;
use App\Resolvers\Scripts\ScriptTestRunResolver;
use App\Support\Resolver\Attributes\Resolver;

final readonly class CancelScriptTestHandler implements CommandHandler
{
    public function __construct(#[Resolver]
        private ScriptTestRunResolver $scriptTestRunResolver) {}

    public function handle(CancelScriptTestCommand $command): void
    {
        $run = $this->scriptTestRunResolver->ofId($command->runId)->locked()->one()->resolve();

        if (! $run->profile_key->equals($command->profile)) {
            throw ProfileDraftRefused::invalidScenario();
        }

        $run->cancel();
    }
}
