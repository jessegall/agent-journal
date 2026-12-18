<?php

declare(strict_types=1);

namespace App\Engine\Settings\Commands\UpdateSetting;

use App\Engine\Bus\Command;
use App\Engine\Settings\Resources\SettingValueResource;

/**
 * Gives a declared setting a value.
 *
 * @extends Command<SettingValueResource>
 */
final readonly class UpdateSettingCommand extends Command
{
    public function __construct(
        public string $key,
        public string|int|bool $value,
    ) {}
}
