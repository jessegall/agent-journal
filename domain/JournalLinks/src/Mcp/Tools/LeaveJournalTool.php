<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Mcp\Tools;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Mcp\Attributes\UseWords;
use App\Mcp\JournalTool;
use Domain\JournalLinks\Commands\LeaveJournalLink\LeaveJournalLinkCommand;
use Domain\JournalLinks\Models\JournalLink;
use Domain\JournalLinks\Policies\JournalLinkPolicy;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

/**
 * Leaves a chat with another journal by its inbox, as that is what an agent has of it.
 */
#[Name('journal_links_leave')]
#[UseWords('journal-links.mcp.leave.done')]
#[Description('journal-links.mcp.leave.description')]
final class LeaveJournalTool extends JournalTool
{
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
    public function handle(
        Request $request,
        CurrentActor $current,
        JournalLinkPolicy $policy,
        CommandBus $commands,
    ): Response {
        $link = JournalLink::query()
            ->notEnded()
            ->forInbox($request->string('inbox')->toString())
            ->option()
            ->filter(static fn (JournalLink $link): bool => $policy->leave($current->actor(), $link));

        if ($link->isEmpty()) {
            return Response::error(__('journal-links.mcp.leave.none'));
        }

        $commands->dispatch(new LeaveJournalLinkCommand($link->get()->id));

        return Response::text(__('journal-links.link.left'));
    }
}
