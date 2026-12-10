<?php

declare(strict_types=1);

namespace Domain\Profiles\Mcp\Tools;

use App\Deprecated\Bus\Attributes\DispatchesCommand;
use App\Deprecated\Bus\Contracts\Command;
use App\Deprecated\Mcp\Support\ToolArgumentSet;
use App\Deprecated\Mcp\Tools\ScriptTool;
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
