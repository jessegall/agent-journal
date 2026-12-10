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

    public function schema(JsonSchema $schema): array
    {
        return [
            'key' => $schema->string()->description('The setting\'s key.')->required(),
        ];
    }

    protected function commandFor(Request $request, Actor $actor): Command
    {
        return new ResetSettingCommand($actor->getKey(), $request->string('key')->toString());
    }
}
