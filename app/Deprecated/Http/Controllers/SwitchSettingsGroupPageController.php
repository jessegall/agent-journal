<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Controllers;

use App\Deprecated\Bus\Attributes\DispatchesCommand;
use App\Deprecated\Bus\Contracts\CommandBus;
use App\Deprecated\Http\Requests\Settings\SwitchSettingsGroupRequest;
use App\Deprecated\Http\Responses\PageActionResponder;
use App\Deprecated\Settings\Commands\SwitchSettingGroup\SwitchSettingGroupCommand;
use App\Deprecated\Settings\Dtos\GroupReference;
use App\Deprecated\Settings\Enums\GroupSwitch;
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
