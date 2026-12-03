<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Routes;

use Domain\Chat\ChatDomain;
use Domain\Chat\Commands\StartChat\StartChatCommand;
use Illuminate\Support\Str;
use Tests\Support\DomainBoot;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

/**
 * The owner starts a chat with a title and the users named, with the payload the page records: one StartChatCommand,
 * and the new chat opens on its own page.
 */
#[TestsRoute('POST', 'chat.create-group')]
final class CreateGroupChatControllerCreateGroupPostTest extends GuardedRouteEntryTestCase
{
    public function test_the_new_chat_opens_on_its_own_page(): void
    {
        $inboxId = strtolower((string) Str::ulid());
        $this->journal->owner()->recordCommands()->recorderReply(StartChatCommand::class, $inboxId);

        $this->journal->post('chat.create-group', payload: ['title' => 'Design', 'userIds' => []])
            ->assertRedirect(route('chat.conversation', ['conversation' => $inboxId]));
    }

    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(ChatDomain::class);
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner();

        return RouteCall::recorded('chat-create-group', [])
            ->reply(StartChatCommand::class, strtolower((string) Str::ulid()))
            ->expects(StartChatCommand::class, ['title' => 'Design', 'firstMessage' => null]);
    }
}
