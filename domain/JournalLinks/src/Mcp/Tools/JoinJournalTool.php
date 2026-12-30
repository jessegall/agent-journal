<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Mcp\Tools;

use App\Engine\Bus\Exceptions\DomainRefusal;
use App\Engine\Drivers\Attributes\SensitiveTool;
use App\Mcp\Attributes\RequiresSkill;
use App\Mcp\Attributes\UseWords;
use App\Mcp\JournalTool;
use Domain\JournalLinks\Data\JoinJournalData;
use Domain\JournalLinks\Support\JournalJoiner;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

/**
 * Joins another journal, which gets its request while no command waits for it.
 */
#[SensitiveTool]
#[Name('journal_links_join')]
#[RequiresSkill('journal-links')]
#[UseWords('journal-links.mcp.join.done')]
#[Description('journal-links.mcp.join.description')]
final class JoinJournalTool extends JournalTool
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return ['link' => $schema->string()->description(__('journal-links.mcp.join.link'))->required()];
    }

    /**
     * Joins, and gives the inbox of the chat that opened; or says why the link opens nothing.
     */
    public function handle(Request $request, JournalJoiner $journals): Response
    {
        try {
            $link = $journals->join(JoinJournalData::new($request->string('link')->toString()));
        } catch (DomainRefusal $refusal) {
            return Response::error($refusal->messageForAgent());
        }

        return Response::json([
            'inbox' => $link->inboxId->get(),
            'journal' => $link->journalName,
        ]);
    }
}
