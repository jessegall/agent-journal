<?php

declare(strict_types=1);

namespace App\Http\Controllers\Settings;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Settings\Commands\ResetSetting\ResetSettingCommand;
use App\Http\Requests\SettingResetRequest;
use App\Http\Responses\Contracts\PageActionResponder;
use Illuminate\Http\RedirectResponse;

/**
 * The reset of one setting on the settings page, which its row shows as saved.
 */
final readonly class ResetSettingController
{
    public function __construct(
        private CommandBus $commands,
        private PageActionResponder $responder,
    ) {}

    /**
     * Sets the setting back to its default and goes back to the page.
     */
    public function __invoke(SettingResetRequest $request, string $setting): RedirectResponse
    {
        $this->commands->dispatch(new ResetSettingCommand($setting));

        return $this->responder->back();
    }
}
