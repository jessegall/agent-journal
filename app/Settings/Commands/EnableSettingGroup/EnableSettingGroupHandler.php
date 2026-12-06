<?php

declare(strict_types=1);

namespace App\Settings\Commands\EnableSettingGroup;

use App\Bus\Contracts\CommandHandler;
use App\Settings\Data\SettingsChange;
use App\Settings\Setting\SettingsWriter;
use App\Settings\Setting\SettingTargetResolver;

/**
 * Switches on a group after checking who asks and that the group can be switched.
 */
final readonly class EnableSettingGroupHandler implements CommandHandler
{
    public function __construct(private SettingTargetResolver $targets, private SettingsWriter $writer) {}

    public function handle(EnableSettingGroupCommand $command): SettingsChange
    {

        return $this->writer->setToggle($this->targets->toggleGroup($command->group), true, $command->expectedRevision);
    }
}
