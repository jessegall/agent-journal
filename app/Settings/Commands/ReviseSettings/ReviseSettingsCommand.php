<?php

declare(strict_types=1);

namespace App\Settings\Commands\ReviseSettings;

use App\Bus\Attributes\HandledBy;
use App\Settings\Data\SettingsChange;
use App\Settings\Enums\SettingTarget;
use App\Settings\SettingCommand;
use App\Settings\Storage\EncodedValue;

/**
 * Stores one setting or group switch of an owner as its next revision, or, with no value, lets it follow its default
 * again. Only setting a value and switching a group run it.
 *
 * @extends SettingCommand<SettingsChange>
 */
#[HandledBy(ReviseSettingsHandler::class)]
final readonly class ReviseSettingsCommand extends SettingCommand
{
    public function __construct(
        public SettingTarget $target,
        public string $owner,
        public string $key,
        public int $expectedRevision,
        public EncodedValue|null $value = null,
    ) {}
}
