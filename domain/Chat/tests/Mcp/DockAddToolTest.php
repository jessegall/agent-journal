<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Mcp;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Processes\Enums\OutputStream;
use Domain\Chat\ChatDomain;
use Domain\Chat\Commands\DockSource\DockSourceCommand;
use Domain\Chat\Data\DockResult;
use Domain\Chat\Dtos\DockedOutput;
use Domain\Chat\Enums\DockOutcome;
use Domain\Chat\Mcp\Tools\DockAddTool;
use Domain\Chat\Support\Cards\DockIdentity;
use Domain\Chat\Support\Docking\OutputDockableProvider;
use Domain\Chat\Tests\Fixtures\ChatFixtureBuilder;
use Illuminate\Support\Str;
use Tests\Deprecated\Support\DomainBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsMcpTool;
use Tests\Deprecated\Support\Entries\McpToolEntryTestCase;
use Tests\Deprecated\Support\Entries\ToolCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

/**
 * An agent in a chat with the owner docks a record above their conversation.
 */
#[TestsMcpTool(DockAddTool::class)]
final class DockAddToolTest extends McpToolEntryTestCase
{
    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(ChatDomain::class);
    }

    protected function arrange(TestJournal $journal): ToolCall
    {
        $start = $journal->owner()->signedStart('Builder');

        $journal->fixtures(ChatFixtureBuilder::class)->pairChat(
            ActorReference::of($journal->ownerUser()),
            ActorReference::of($start->agent),
        );

        $run = strtolower((string) Str::ulid());
        $sourceId = DockedOutput::keyOf($run, 1, OutputStream::Stdout);
        $source = new DockIdentity(OutputDockableProvider::DOCK_TYPE, $sourceId);

        return ToolCall::by($start)
            ->arguments(['type' => $source->type, 'id' => $source->id, 'request_key' => 'dock-add-1'])
            ->reply(DockSourceCommand::class, DockResult::of(DockOutcome::Added, 'placement-1'))
            ->expects(DockSourceCommand::class, ['source' => $source]);
    }
}
