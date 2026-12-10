<?php

declare(strict_types=1);

namespace Domain\Profiles\Http\Controllers\Pages;

use App\Bus\Attributes\DispatchesCommand;
use App\Bus\Contracts\CommandBus;
use App\Http\Responses\PageActionResponder;
use App\Sessions\Support\StartProfileKey;
use Domain\Profiles\Commands\CancelScriptTest\CancelScriptTestCommand;
use Illuminate\Http\RedirectResponse;

/**
 * @deprecated
 */
final readonly class CancelScriptTestController
{
    #[DispatchesCommand(CancelScriptTestCommand::class)]
    public function __invoke(
        string $profile,
        string $run,
        CommandBus $commands,
        PageActionResponder $responses,
    ): RedirectResponse {
        $commands->run(new CancelScriptTestCommand(profile: StartProfileKey::fromString($profile), runId: $run));

        return $responses->back();
    }
}
