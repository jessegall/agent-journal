<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Bus\Attributes\Dispatches;
use App\Bus\Contracts\Command;
use App\Mcp\Support\ToolArguments;
use App\Profiles\Commands\EditScriptDraft\EditScriptDraftCommand;
use App\Profiles\Dtos\DraftReplacement;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;

#[Name('script_edit')]
#[Dispatches(EditScriptDraftCommand::class)]
#[Description('Replace the specified UTF-8 byte range in the working script.')]
final class EditScriptDraftTool extends ScriptTool
{
    protected function writeSchema(JsonSchema $schema): array
    {
        return [
            'profile' => $schema->string()->required(),
            'working_version' => $schema->integer()->min(0)->required(),
            'start' => $schema->integer()->min(0)->required(),
            'before' => $schema->string()->required(),
            'after' => $schema->string()->required(),
        ];
    }

    protected function command(ToolArguments $arguments): Command
    {
        $change = DraftReplacement::validateAndCreate([
            'version' => $arguments->wholeNumber('working_version'),
            'start' => $arguments->wholeNumber('start'),
            'before' => $arguments->text('before'),
            'after' => $arguments->text('after'),
        ]);

        return new EditScriptDraftCommand($arguments->profileKey('profile'), $change);
    }
}
