<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Engine\Settings\Commands\ResetSetting\ResetSettingCommand;
use App\Mcp\CommandTool;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Override;

#[Description('Gives a setting its default back.')]
final class ResetSettingTool extends CommandTool
{
    protected string $name = 'settings_reset';

    protected string $command = ResetSettingCommand::class;

    /**
     * The arguments of the tool.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'key' => $schema->string()->description('The setting\'s key.')->required(),
        ];
    }
}
