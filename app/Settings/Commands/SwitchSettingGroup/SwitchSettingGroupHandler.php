<?php

declare(strict_types=1);

namespace App\Settings\Commands\SwitchSettingGroup;

use App\Bus\Contracts\CommandHandler;
use App\Settings\Data\SettingsChange;
use App\Settings\Enums\GroupSwitch;
use App\Settings\Setting\SettingQuery;
use App\Settings\Setting\SettingsWriter;

/**
 * Stores a group's switch, or removes it so the group follows its default, once the group is known to be switchable.
 */
final readonly class SwitchSettingGroupHandler implements CommandHandler
{
    public function __construct(private SettingQuery $targets, private SettingsWriter $writer) {}

    public function handle(SwitchSettingGroupCommand $command): SettingsChange
    {
        $group = $this->targets->toggleGroup($command->group);

        if ($command->switch === GroupSwitch::Inherit) {
            return $this->writer->resetToggle($group, $command->expectedRevision);
        }

        return $this->writer->setToggle($group, $command->switch === GroupSwitch::On, $command->expectedRevision);
    }
}
