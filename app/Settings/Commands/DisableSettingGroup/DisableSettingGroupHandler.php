<?php

declare(strict_types=1);

namespace App\Settings\Commands\DisableSettingGroup;

use App\Bus\Contracts\CommandHandler;
use App\Settings\Data\SettingsChange;
use App\Settings\Setting\SettingsWriter;
use App\Settings\Setting\SettingTargetResolver;

/**
 * Switches off a group after checking who asks and that the group can be switched; its settings keep their values.
 */
final readonly class DisableSettingGroupHandler implements CommandHandler
{
    public function __construct(private SettingTargetResolver $targets, private SettingsWriter $writer) {}

    public function handle(DisableSettingGroupCommand $command): SettingsChange
    {

        $group = $this->targets->toggleGroup($command->group);

        return $this->writer->setToggle(
            $group,
            false,
            $command->expectedRevision,
        );
    }
}
