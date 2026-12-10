<?php

declare(strict_types=1);

namespace App\Settings\Commands\SwitchSettingGroup;

use App\Bus\Concerns\InteractsWithBus;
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
 *
 * @deprecated
 */
final readonly class SwitchSettingGroupHandler implements CommandHandler
{
    use InteractsWithBus;

    public function __construct(private SettingQuery $targets, private SettingRegistry $registry) {}

    /**
     * @return Generator<int, ReviseSettingsCommand, mixed, SettingsChange>
     */
    public function handle(SwitchSettingGroupCommand $command): Generator
    {
        $group = $this->targets->toggleGroup($command->group);

        $switch = $command->switch;

        $owner = $this->registry->ownerOf($group)->owner;
        $value = $this->storedValueOf($switch);

        return yield from $this->childResult(new ReviseSettingsCommand(
            SettingTarget::Group,
            $owner,
            $group->key,
            $command->expectedRevision,
            $value,
        ));
    }

    /**
     * What the switch stores: nothing for inherit, else whether the group is on.
     */
    private function storedValueOf(GroupSwitch $switch): EncodedValue|null
    {
        if ($switch === GroupSwitch::Inherit) {
            return null;
        }

        return EncodedValue::of($switch === GroupSwitch::On);
    }
}
