<?php

declare(strict_types=1);

namespace Domain\Profiles\Mcp\Tools;

use App\Bus\Attributes\DispatchesCommand;
use App\Bus\Contracts\Command;
use App\Mcp\Support\ToolArgumentSet;
use App\Mcp\Tools\ScriptTool;
use Domain\Profiles\Commands\ReadScriptDraft\ReadScriptDraftCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;

/**
 * @deprecated
 */
#[Name('script_drafts_read')]
#[DispatchesCommand(ReadScriptDraftCommand::class)]
#[Description('Read the working script and its version for the bound profile.')]
final class ReadScriptDraftTool extends ScriptTool
{
    protected function writeSchema(JsonSchema $schema): array
    {
        return [
            'profile' => $schema->string()->required(),
        ];
    }

    protected function command(ToolArgumentSet $arguments): Command
    {
        return new ReadScriptDraftCommand($arguments->profileKey());
    }
}
