<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Engine\Settings\Commands\ResetSetting\ResetSettingCommand;
use App\Mcp\CommandTool;
use App\Mcp\Tools\Concerns\RefusesUserSettings;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[Name('settings_reset')]
#[Description('core.mcp.tools.reset_setting.description')]
final class ResetSettingTool extends CommandTool
{
    use RefusesUserSettings;

    protected string $command = ResetSettingCommand::class;

    /**
     * The arguments of the tool.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'key' => $schema->string()->description(__('core.mcp.tools.reset_setting.key.description'))->required(),
        ];
    }
}
