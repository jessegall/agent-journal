<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Command;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use App\Mcp\CommandTool;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Gives a setting a value.')]
final class UpdateSettingTool extends CommandTool
{
    protected string $name = 'settings_update';

    /**
     * The arguments of the tool.
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'key' => $schema->string()->description('The setting\'s key, such as agents.default_model.')->required(),
            'value' => $schema->string()->description('Its new value.')->required(),
        ];
    }

    /**
     * Makes the command that updates the setting.
     */
    protected function commandFor(Request $request, Actor $actor): Command
    {
        $key = $request->string('key')->toString();
        $value = $request->string('value')->toString();

        return new UpdateSettingCommand($actor->getKey(), $key, $value);
    }
}
