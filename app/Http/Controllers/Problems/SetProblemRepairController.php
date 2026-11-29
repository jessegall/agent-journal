<?php

declare(strict_types=1);

namespace App\Http\Controllers\Problems;

use App\Bus\Attributes\Dispatches;
use App\Bus\Contracts\CommandBus;
use App\Http\Requests\Problems\SetProblemRepairRequest;
use App\Http\Responses\PageActionAnswers;
use App\Settings\Commands\SetBooleanSetting\SetBooleanSettingCommand;
use App\Settings\Contracts\SettingCommands;
use App\Settings\CoreSettings;
use Illuminate\Http\RedirectResponse;

/**
 * The owner turns Fix known problems myself on or off from the console, through the same revisioned write as
 * Settings, so a change made in another tab refuses a stale one.
 */
final readonly class SetProblemRepairController
{
    #[Dispatches(SetBooleanSettingCommand::class)]
    public function __invoke(
        SetProblemRepairRequest $request,
        CoreSettings $core,
        SettingCommands $settings,
        CommandBus $commands,
        PageActionAnswers $answers,
    ): RedirectResponse {
        $commands->run($settings->boolean($core->fixKnownProblems, $request->isEnabled(), $request->revision()));

        return $answers->back();
    }
}
