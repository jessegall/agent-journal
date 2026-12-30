<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Mcp\Tools;

use App\Engine\Drivers\Attributes\SensitiveTool;
use App\Mcp\Attributes\RequiresSkill;
use App\Mcp\Attributes\UseWords;
use App\Mcp\CommandTool;
use Domain\JournalLinks\Commands\CreateJournalInvite\CreateJournalInviteCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[SensitiveTool]
#[RequiresSkill('journal-links')]
#[Name('journal_invites_create')]
#[UseWords('journal-links.mcp.create.done')]
#[Description('journal-links.mcp.create.description')]
final class CreateJournalInviteTool extends CommandTool
{
    protected string $command = CreateJournalInviteCommand::class;

    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return ['label' => $schema->string()->description(__('journal-links.mcp.create.label'))->required()];
    }
}
