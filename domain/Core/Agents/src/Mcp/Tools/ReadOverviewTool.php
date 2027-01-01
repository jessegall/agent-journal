<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Mcp\Tools;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Domains\Counted;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Overview\OverviewReader;
use App\Engine\Overview\ShortList;
use App\Engine\Publishing\Contracts\PublishedTextReader;
use App\Mcp\Attributes\AlwaysLoaded;
use App\Mcp\Attributes\MostQueries;
use App\Mcp\Attributes\SafeWithOutsiders;
use App\Mcp\Attributes\UseWords;
use App\Mcp\Attributes\WholeOutput;
use App\Mcp\JournalTool;
use Domain\Core\Agents\Enums\OverviewPart;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\MessageHeader;
use Domain\Core\Inboxes\MessageFilters;
use Domain\Core\Inboxes\MessageHeaders;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

/**
 * Gives an agent everything it needs to go on: what waits for it, what it holds, and what to do next.
 */
#[WholeOutput]
#[AlwaysLoaded]
#[Name(self::NAME)]
#[SafeWithOutsiders]
#[UseWords('agents.mcp.tools.read_overview.done')]
#[Description('agents.mcp.tools.read_overview.description')]
#[MostQueries(62, 'it gives all an agent has, its goals among it, and a long list from both ends')]
final class ReadOverviewTool extends JournalTool
{
    public const string NAME = 'overview_read';

    /**
     * The most waiting messages the overview names.
     */
    private const int MESSAGE_LIMIT = 20;

    public function __construct(
        private readonly CurrentActor $current,
        private readonly OverviewReader $overview,
        private readonly InboxesApi $inboxes,
        private readonly PublishedTextReader $publishedText,
    ) {}

    /**
     * Gives the overview of the acting agent, or the text on how to work with the journal.
     */
    public function handle(Request $request): Response
    {
        $actor = $this->current->actor();
        $part = $request->enum('part', OverviewPart::class, OverviewPart::Overview);

        foreach ($this->journalTextFor($actor, $part) as $text) {
            return Response::text($text);
        }

        $texts = $this->overview->textsFor($actor);
        $waiting = $this->waitingMessagesOf($actor);

        return Response::text(
            implode(OverviewReader::SEPARATOR, [...$texts, ...$waiting, __('agents.overview.next')]),
        );
    }

    /**
     * The arguments of the tool.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        $parts = array_column(OverviewPart::cases(), 'value');

        return ['part' => $schema->string()->enum($parts)->description(__('agents.mcp.tools.read_overview.part'))];
    }

    /**
     * How to work with the journal, when that part is read; none for an agent without such a text.
     *
     * @param  Actor  $actor
     * @param  OverviewPart  $part
     * @return Option<string>
     */
    private function journalTextFor(Actor $actor, OverviewPart $part): Option
    {
        if ($part->isNot(OverviewPart::Journal)) {
            return new None();
        }

        return $this->publishedText->textOf($actor->actorId());
    }

    /**
     * The messages the actor has not read, under a heading; none when none wait.
     *
     * @param  Actor  $actor
     * @return list<string>
     */
    private function waitingMessagesOf(Actor $actor): array
    {
        $filters = MessageFilters::all()->forActor($actor)->unreadBy($actor);
        $firstFilters = $filters->first(self::MESSAGE_LIMIT);
        $waiting = $this->inboxes->findMessages($firstFilters, new MessageHeaders());
        $lines = $waiting->map(self::lineOf(...))->values()->all();

        if ($waiting->count() === self::MESSAGE_LIMIT) {
            $total = $this->inboxes->findMessages($filters, new Counted())->get('total', 0);
            $leftOut = $total - self::MESSAGE_LIMIT;

            array_push($lines, ...ShortList::othersLine($leftOut, 'agents.overview.messages_left_out'));
        }

        if ($lines === []) {
            return [];
        }

        $heading = __('agents.overview.messages');

        return ["## {$heading}\n\n".implode("\n", $lines)];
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
