<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Mcp\Tools;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Mcp\Attributes\RequiresSkill;
use App\Mcp\Attributes\UseWords;
use App\Mcp\CommandTool;
use Domain\JournalLinks\Commands\WithdrawJournalInvite\WithdrawJournalInviteCommand;
use Domain\JournalLinks\Models\JournalInvite;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[RequiresSkill('journal-links')]
#[Name('journal_invites_withdraw')]
#[UseWords('journal-links.mcp.withdraw.done')]
#[Policy(JournalInvite::class, Authorize::Delete)]
#[Description('journal-links.mcp.withdraw.description')]
final class WithdrawJournalInviteTool extends CommandTool
{
    protected string $command = WithdrawJournalInviteCommand::class;

    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return ['invite' => $schema->string()->description(__('journal-links.mcp.withdraw.invite'))->required()];
    }
}
