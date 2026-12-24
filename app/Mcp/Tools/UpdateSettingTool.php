<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use App\Mcp\CommandTool;
use App\Mcp\Tools\Concerns\RefusesUserSettings;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[Name('settings_update')]
#[Description('core.mcp.tools.update_setting.description.gives_a_setting')]
final class UpdateSettingTool extends CommandTool
{
    use RefusesUserSettings;

    protected string $command = UpdateSettingCommand::class;

    /**
     * The arguments of the tool.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'key' => $schema->string()->description(__('core.mcp.tools.update_setting.key.description'))->required(),
            'value' => $schema->string()
                ->description(__('core.mcp.tools.update_setting.description.its_new_value'))
                ->required(),
        ];
    }
}
