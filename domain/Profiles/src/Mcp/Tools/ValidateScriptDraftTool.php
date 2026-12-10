<?php

declare(strict_types=1);

namespace Domain\Profiles\Mcp\Tools;

use App\Bus\Attributes\DispatchesCommand;
use App\Bus\Contracts\Command;
use App\Mcp\Support\ToolArgumentSet;
use App\Mcp\Tools\ScriptTool;
use Domain\Profiles\Commands\ValidateScriptDraft\ValidateScriptDraftCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;

/**
 * @deprecated
 */
#[Name('script_drafts_validate')]
#[DispatchesCommand(ValidateScriptDraftCommand::class)]
#[Description('Check the exact working version of the script for the bound profile.')]
final class ValidateScriptDraftTool extends ScriptTool
{
    protected function writeSchema(JsonSchema $schema): array
    {
        return [
            'profile' => $schema->string()->required(),
            'working_version' => $schema->integer()->min(0)->required(),
        ];
    }

    protected function command(ToolArgumentSet $arguments): Command
    {
        $profile = $arguments->profileKey();
        $version = $arguments->wholeNumber('working_version');

        return new ValidateScriptDraftCommand($profile, $version);
    }
}
