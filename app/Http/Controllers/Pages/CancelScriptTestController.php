<?php

declare(strict_types=1);

namespace App\Http\Controllers\Pages;

use App\Bus\Attributes\Dispatches;
use App\Bus\Contracts\CommandBus;
use App\Http\Responses\PageActionResponses;
use App\Profiles\Data\ProfileKey;
use App\Scripts\Commands\CancelScriptTest\CancelScriptTestCommand;
use Illuminate\Http\RedirectResponse;

final readonly class CancelScriptTestController
{
    #[Dispatches(CancelScriptTestCommand::class)]
    public function __invoke(
        string $profile,
        string $run,
        CommandBus $commands,
        PageActionResponses $responses,
    ): RedirectResponse {
        $commands->run(new CancelScriptTestCommand(ProfileKey::fromString($profile), $run));

        return $responses->back();
    }
}
