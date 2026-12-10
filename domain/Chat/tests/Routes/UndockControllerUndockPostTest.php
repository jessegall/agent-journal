<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Routes;

use Domain\Chat\ChatDomain;
use Domain\Chat\Commands\UndockSource\UndockSourceCommand;
use Domain\Chat\Data\DockResult;
use Domain\Chat\Enums\DockOutcome;
use Domain\Chat\Support\Cards\DockIdentity;
use Illuminate\Support\Str;
use Tests\Deprecated\Support\DomainBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

/**
 * The owner takes a entry off the dock of one of their chats.
 */
#[TestsRoute('POST', 'chat.undock')]
final class UndockControllerUndockPostTest extends GuardedRouteEntryTestCase
{
    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(ChatDomain::class);
    }

    public function test_undocking_on_chats_page_returns_to_that_page_and_its_dock_page(): void
    {
        $call = $this->arrangedCall();
        $this->journal->recordCommands()->recorderReplies($call->replies);
        $chat = '/chat?agent=01m8b0000000000000000agent&dock=page-2';

        $this->journal->post('chat.undock', payload: $call->payload, headers: ['referer' => $chat])
            ->assertRedirect($chat);
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $inbox = $journal->owner()->inboxCalled('Owner');
        $entryId = strtolower((string) Str::ulid());
        $taskId = strtolower((string) Str::ulid());

        return RouteCall::as(Caller::User)
            ->payload(['inboxId' => $inbox->id, 'entryId' => $entryId, 'type' => 'tasks.task', 'id' => $taskId])
            ->reply(UndockSourceCommand::class, DockResult::of(DockOutcome::Removed, $entryId))
            ->expects(UndockSourceCommand::class, [
                'inboxId' => $inbox->id,
                'entryId' => $entryId,
                'source' => new DockIdentity('tasks.task', $taskId),
            ]);
    }
}
