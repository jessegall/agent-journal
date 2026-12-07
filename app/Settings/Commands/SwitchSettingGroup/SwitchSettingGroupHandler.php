<?php

declare(strict_types=1);

namespace App\Settings\Commands\SwitchSettingGroup;

use App\Bus\Child;
use App\Bus\Contracts\CommandHandler;
use App\Settings\Commands\ReviseSettings\ReviseSettingsCommand;
use App\Settings\Data\SettingsChange;
use App\Settings\Enums\GroupSwitch;
use App\Settings\Enums\SettingTarget;
use App\Settings\Setting\SettingQuery;
use App\Settings\Setting\SettingRegistry;
use App\Settings\Storage\EncodedValue;
use Generator;

/**
 * Stores a group's switch, or removes it so the group follows its default, once the group is known to be switchable;
 * storing it is the owner's settings' next revision.
 */
final readonly class SwitchSettingGroupHandler implements CommandHandler
{
    public function __construct(private SettingQuery $targets, private SettingRegistry $registry) {}

    /**
     * @return Generator<int, ReviseSettingsCommand, mixed, SettingsChange>
     */
    public function handle(SwitchSettingGroupCommand $command): Generator
    {
        $group = $this->targets->toggleGroup($command->group);
        $switch = $command->switch;
        $owner = $this->registry->ownerOf($group)->owner;
        $value = $switch === GroupSwitch::Inherit ? null : EncodedValue::of($switch === GroupSwitch::On);

        return yield from Child::result(new ReviseSettingsCommand(
            $owner,
            SettingTarget::Group,
            $group->key,
            $command->expectedRevision,
            $value,
        ));
    }
}
