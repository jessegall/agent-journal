<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Command;
use App\Engine\Settings\Commands\ResetSetting\ResetSettingCommand;
use App\Mcp\CommandTool;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Gives a setting its default back.')]
final class ResetSettingTool extends CommandTool
{
    protected string $name = 'settings_reset';

    /**
     * The arguments of the tool.
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'key' => $schema->string()->description('The setting\'s key.')->required(),
        ];
    }

    /**
     * Makes the command that resets the setting.
     */
    protected function commandFor(Request $request, Actor $actor): Command
    {
        return new ResetSettingCommand($actor->getKey(), $request->string('key')->toString());
    }
}
