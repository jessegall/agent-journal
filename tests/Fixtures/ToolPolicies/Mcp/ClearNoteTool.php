<?php

declare(strict_types=1);

namespace Tests\Fixtures\ToolPolicies\Mcp;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Mcp\CommandTool;
use Laravel\Mcp\Server\Attributes\Name;
use Tests\Fixtures\ToolPolicies\Commands\DeleteNoteCommand;
use Tests\Fixtures\ToolPolicies\Models\Note;

#[Name('notes_clear')]
#[Policy(Note::class, Authorize::Update)]
final class ClearNoteTool extends CommandTool
{
    protected string $command = DeleteNoteCommand::class;
}
