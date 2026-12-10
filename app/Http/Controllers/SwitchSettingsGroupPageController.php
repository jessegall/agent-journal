<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Bus\Attributes\DispatchesCommand;
use App\Bus\Contracts\CommandBus;
use App\Http\Requests\Settings\SwitchSettingsGroupRequest;
use App\Http\Responses\PageActionResponder;
use App\Settings\Commands\SwitchSettingGroup\SwitchSettingGroupCommand;
use App\Settings\Dtos\GroupReference;
use App\Settings\Enums\GroupSwitch;
use Illuminate\Http\RedirectResponse;

/**
 * Switches a settings group on or off from the settings page, against the revision the page read, so a group changed
 * meanwhile is refused instead of overwritten.
 *
 * @deprecated
 */
final readonly class SwitchSettingsGroupPageController
{
    #[DispatchesCommand(SwitchSettingGroupCommand::class)]
    public function __invoke(
        SwitchSettingsGroupRequest $request,
        CommandBus $commands,
        PageActionResponder $responses,
    ): RedirectResponse {
        $group = GroupReference::read($request->owner(), $request->group());
        $revision = $request->expectedRevision();

        $switch = $request->isOn() ? GroupSwitch::On : GroupSwitch::Off;

        $commands->run(new SwitchSettingGroupCommand($group, $switch, $revision));

        return $responses->back();
    }
}
