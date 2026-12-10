<?php

declare(strict_types=1);

namespace Domain\Profiles\Mcp\Tools;

use App\Bus\Attributes\DispatchesCommand;
use App\Bus\Contracts\Command;
use App\Mcp\Support\ToolArgumentSet;
use App\Mcp\Tools\ScriptTool;
use Domain\Profiles\Commands\SaveScriptRevision\SaveScriptRevisionCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;

/**
 * @deprecated
 */
#[Name('script_revisions_save')]
#[DispatchesCommand(SaveScriptRevisionCommand::class)]
#[Description('Save the checked working script as one numbered revision with the owner’s approval.')]
final class SaveScriptRevisionTool extends ScriptTool
{
    protected function writeSchema(JsonSchema $schema): array
    {
        return [
            'profile' => $schema->string()->required(),
            'working_version' => $schema->integer()->min(0)->required(),
            'saved_revision' => $schema->integer()->min(0)->required(),
        ];
    }

    protected function command(ToolArgumentSet $arguments): Command
    {
        $profile = $arguments->profileKey();
        $workingVersion = $arguments->wholeNumber('working_version');
        $savedRevision = $arguments->wholeNumber('saved_revision');

        return new SaveScriptRevisionCommand($profile, $workingVersion, $savedRevision);
    }
}
