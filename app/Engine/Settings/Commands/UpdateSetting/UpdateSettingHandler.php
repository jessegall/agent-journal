<?php

declare(strict_types=1);

namespace App\Engine\Settings\Commands\UpdateSetting;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Settings\Exceptions\SettingRefused;
use App\Engine\Settings\Models\SettingValue;
use App\Engine\Settings\SettingDeclarations;

#[Handles(UpdateSettingCommand::class)]
final readonly class UpdateSettingHandler extends CommandHandler
{
    public function __construct(private SettingDeclarations $declarations) {}

    /**
     * Stores the value of the setting.
     */
    public function handle(UpdateSettingCommand $command): SettingValue
    {
        $declaration = $this->declarations->find($command->key)->getOrThrow(SettingRefused::undeclared($command->key));

        return SettingValue::store($declaration, $command->value);
    }
}
