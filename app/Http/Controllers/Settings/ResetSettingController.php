<?php

declare(strict_types=1);

namespace App\Http\Controllers\Settings;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\CommandBus;
use App\Engine\Settings\Commands\ResetSetting\ResetSettingCommand;
use App\Http\Responses\PageActionResponder;
use Illuminate\Http\RedirectResponse;

/**
 * The Reset to default of one setting on the settings page.
 */
final readonly class ResetSettingController
{
    /**
     * The notice a reset setting shows.
     */
    private const string RESET = 'Setting reset to its default.';

    public function __construct(
        private CommandBus $commands,
        private CurrentActor $current,
        private PageActionResponder $responder,
    ) {}

    /**
     * Sets the setting back to its default and goes back to the page.
     */
    public function __invoke(string $setting): RedirectResponse
    {
        $actorId = $this->current->actor()->getKey();
        $this->commands->dispatch(new ResetSettingCommand($actorId, $setting));

        return $this->responder->backWithNotice(self::RESET);
    }
}
