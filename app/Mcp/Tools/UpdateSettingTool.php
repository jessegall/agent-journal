<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use App\Mcp\CommandTool;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Override;

#[Description('Gives a setting a value.')]
final class UpdateSettingTool extends CommandTool
{
    protected string $name = 'settings_update';

    protected string $command = UpdateSettingCommand::class;

    /**
     * The arguments of the tool.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'key' => $schema->string()->description('The setting\'s key, such as agents.default_model.')->required(),
            'value' => $schema->string()->description('Its new value.')->required(),
        ];
    }
}
