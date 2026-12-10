<?php

declare(strict_types=1);

namespace Domain\Profiles\Http\Controllers\Pages;

use App\Deprecated\Bus\Attributes\DispatchesCommand;
use App\Deprecated\Bus\Contracts\CommandBus;
use App\Deprecated\Http\Responses\PageActionResponder;
use App\Deprecated\Sessions\Support\StartProfileKey;
use Domain\Profiles\Commands\SaveScriptRevision\SaveScriptRevisionCommand;
use Domain\Profiles\Http\Requests\Scripts\SaveScriptRevisionRequest;
use Illuminate\Http\RedirectResponse;

/**
 * @deprecated
 */
final readonly class SaveScriptRevisionPageController
{
    #[DispatchesCommand(SaveScriptRevisionCommand::class)]
    public function __invoke(
        string $profile,
        SaveScriptRevisionRequest $request,
        CommandBus $commands,
        PageActionResponder $responses,
    ): RedirectResponse {
        $key = StartProfileKey::fromString($profile);
        $input = $request->toData();
        $revision = $commands->run(new SaveScriptRevisionCommand($key, $input->workingVersion, $input->savedRevision))->get();

        return $responses->backWith('savedRevision', $revision);
    }
}
