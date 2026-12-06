<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Bus\Attributes\DispatchesCommand;
use App\Bus\Contracts\CommandBus;
use App\Http\Requests\Settings\SwitchSettingsGroupRequest;
use App\Http\Responses\PageActionResponder;
use App\Settings\Commands\DisableSettingGroup\DisableSettingGroupCommand;
use App\Settings\Commands\EnableSettingGroup\EnableSettingGroupCommand;
use App\Settings\Dtos\GroupReference;
use Illuminate\Http\RedirectResponse;

/**
 * Switches a settings group on or off from the settings page, against the revision the page read, so a group changed
 * meanwhile is refused instead of overwritten.
 */
final readonly class SwitchSettingsGroupPageController
{
    #[DispatchesCommand(EnableSettingGroupCommand::class)]
    #[DispatchesCommand(DisableSettingGroupCommand::class)]
    public function __invoke(
        SwitchSettingsGroupRequest $request,
        CommandBus $commands,
        PageActionResponder $responses,
    ): RedirectResponse {
        $group = GroupReference::read($request->owner(), $request->group());
        $revision = $request->expectedRevision();

        $commands->run(
            $this->switchCommand($request, $group, $revision),
        );

        return $responses->back();
    }

    private function switchCommand(
        SwitchSettingsGroupRequest $request,
        GroupReference $group,
        int $revision,
    ): DisableSettingGroupCommand|EnableSettingGroupCommand {
        if ($request->isOn()) {
            return new EnableSettingGroupCommand($group, $revision);
        }

        return new DisableSettingGroupCommand($group, $revision);
    }
}
