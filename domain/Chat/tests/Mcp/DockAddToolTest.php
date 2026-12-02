<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Mcp;

use App\Support\ActorReference;
use Domain\Chat\ChatDomain;
use Domain\Chat\Commands\DockSource\DockSourceCommand;
use Domain\Chat\Enums\DockOutcome;
use Domain\Chat\Mcp\Tools\DockAddTool;
use Domain\Chat\Tests\Fixtures\ChatFixtures;
use Domain\Chat\Values\DockResult;
use Illuminate\Support\Str;
use Tests\Support\DomainBoot;
use Tests\Support\Entries\Attributes\TestsMcpTool;
use Tests\Support\Entries\McpToolEntryTestCase;
use Tests\Support\Entries\ToolCall;
use Tests\Support\Seeding\TestJournal;

/**
 * An agent in a chat with the owner docks a record above their conversation.
 */
#[TestsMcpTool(DockAddTool::class)]
final class DockAddToolTest extends McpToolEntryTestCase
{
    /**
     * A dockable record's type; the command the tool dispatches is not run, so no such record is made.
     */
    private const string SOURCE_TYPE = 'notes.note';

    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(ChatDomain::class);
    }

    protected function arrange(TestJournal $journal): ToolCall
    {
        $start = $journal->owner()->signedStart('Builder');

        $journal->fixtures(ChatFixtures::class)->pairChat(
            ActorReference::of($journal->ownerUser()),
            ActorReference::of($start->agent),
        );

        $sourceId = strtolower((string) Str::ulid());

        return ToolCall::by($start)
            ->arguments(['type' => self::SOURCE_TYPE, 'id' => $sourceId, 'request_key' => 'dock-add-1'])
            ->reply(DockSourceCommand::class, DockResult::of(DockOutcome::Added, 'placement-1'))
            ->expects(DockSourceCommand::class, ['type' => self::SOURCE_TYPE, 'id' => $sourceId]);
    }
}
