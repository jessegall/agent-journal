<?php

declare(strict_types=1);

namespace Domain\Profiles\Mcp\Tools;

use App\Bus\Attributes\DispatchesCommand;
use App\Bus\Contracts\Command;
use App\Mcp\Support\ToolArgumentSet;
use App\Mcp\Tools\ScriptTool;
use Domain\Profiles\Commands\EditScriptDraft\EditScriptDraftCommand;
use Domain\Profiles\Dtos\DraftReplacement;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;

/**
 * @deprecated
 */
#[Name('script_drafts_edit')]
#[DispatchesCommand(EditScriptDraftCommand::class)]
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

    protected function command(ToolArgumentSet $arguments): Command
    {
        $change = DraftReplacement::validateAndCreate($arguments);

        return new EditScriptDraftCommand($arguments->profileKey(), $change);
    }
}
