<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Mcp\Tools;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Mcp\Attributes\RequiresSkill;
use App\Mcp\Attributes\UseWords;
use App\Mcp\CommandTool;
use Domain\JournalLinks\Commands\LeaveJournalLink\LeaveJournalLinkCommand;
use Domain\JournalLinks\Exceptions\JournalLinkRefused;
use Domain\JournalLinks\Models\JournalLink;
use Domain\JournalLinks\Policies\JournalLinkPolicy;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

/**
 * Leaves a chat with another journal by its inbox, as that is what an agent has of it.
 */
#[Name('journal_links_leave')]
#[RequiresSkill('journal-links')]
#[UseWords('journal-links.mcp.leave.done')]
#[Description('journal-links.mcp.leave.description')]
final class LeaveJournalTool extends CommandTool
{
    protected string $command = LeaveJournalLinkCommand::class;

    public function __construct(
        private readonly CurrentActor $current,
        private readonly JournalLinkPolicy $policy,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return ['inbox' => $schema->string()->description(__('journal-links.mcp.leave.inbox'))->required()];
    }

    /**
     * Leaves the chat of the user the agent works for; any other says that there is none.
     */
    #[Override]
    protected function commandFor(Request $request): LeaveJournalLinkCommand
    {
        $link = JournalLink::query()
            ->notEnded()
            ->forInbox($request->string('inbox')->toString())
            ->option()
            ->filter($this->mayLeave(...))
            ->getOrThrow(JournalLinkRefused::noSharedChat());

        return new LeaveJournalLinkCommand($link->id);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function outputOf(mixed $result): string
    {
        return __('journal-links.link.left');
    }

    /**
     * Whether the agent works for the user the chat of the link is for.
     */
    private function mayLeave(JournalLink $link): bool
    {
        return $this->policy->leave($this->current->actor(), $link);
    }
}
