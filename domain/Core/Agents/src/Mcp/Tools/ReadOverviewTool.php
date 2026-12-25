<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Mcp\Tools;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Overview\OverviewReader;
use App\Mcp\Attributes\SafeWithOutsiders;
use App\Mcp\Attributes\UseWords;
use App\Mcp\JournalTool;
use Domain\Core\Agents\Contracts\CurrentInbox;
use Domain\Core\Agents\Overview\AgentOverview;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\MessageHeader;
use Domain\Core\Inboxes\MessageFilters;
use Domain\Core\Inboxes\MessageHeaders;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;

/**
 * Gives an agent everything it needs to go on: what waits for it, what it holds, and what to do next.
 */
#[Name(self::NAME)]
#[SafeWithOutsiders]
#[UseWords('agents.mcp.tools.read_overview.done')]
#[Description('agents.mcp.tools.read_overview.description')]
final class ReadOverviewTool extends JournalTool
{
    public const string NAME = 'overview_read';

    /**
     * The most waiting messages the overview names.
     */
    private const int MESSAGE_LIMIT = 20;

    public function __construct(
        private readonly CurrentActor $current,
        private readonly AgentOverview $overview,
        private readonly CurrentInbox $inbox,
        private readonly InboxesApi $inboxes,
    ) {}

    /**
     * Gives the overview of the acting agent.
     */
    public function handle(): Response
    {
        $actor = $this->current->actor();
        $closing = [...$this->waitingMessagesOf($actor), __('agents.overview.next')];
        $texts = $this->overview->textsFor($actor, $this->inbox->id(), $closing);

        return Response::text(implode(OverviewReader::SEPARATOR, [...$texts, ...$closing]));
    }

    /**
     * The messages the actor has not read, under a heading; none when none wait.
     *
     * @param  Actor  $actor
     * @return list<string>
     */
    private function waitingMessagesOf(Actor $actor): array
    {
        $waiting = MessageFilters::all()->forActor($actor)->waitingFor($actor)->first(self::MESSAGE_LIMIT);

        $lines = $this->inboxes->findMessages($waiting, new MessageHeaders())->map(self::lineOf(...))->values()->all();

        if ($lines === []) {
            return [];
        }

        return [implode("\n", ['## '.__('agents.overview.messages'), '', ...$lines])];
    }

    /**
     * The line that shows the message.
     */
    private static function lineOf(MessageHeader $message): string
    {
        return __('agents.overview.message', [
            'number' => $message->number,
            'message' => $message->id,
            'inbox' => $message->inboxId,
        ]);
    }
}
