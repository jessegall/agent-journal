<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Routes;

use App\Messages\Models\Message;
use App\Support\Data\RecordIdentity;
use Domain\Chat\ChatDomain;
use Domain\Chat\Commands\PostChatMessage\PostChatMessageCommand;
use Illuminate\Support\Str;
use Tests\Support\DomainBoot;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

/**
 * The owner sends a message into one of their chats, with the files attached to it.
 */
#[TestsRoute('POST', 'chat.send')]
final class SendMessageControllerSendPostTest extends GuardedRouteEntryTestCase
{
    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(ChatDomain::class);
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $inbox = $journal->owner()->inboxCalled('Owner');

        return RouteCall::recorded('chat-send', ['01JPAGEREQUESTINBOX0000000' => $inbox->id])
            ->reply(PostChatMessageCommand::class, RecordIdentity::read(new Message()->getMorphClass(), strtolower((string) Str::ulid())))
            ->expects(PostChatMessageCommand::class, ['inboxId' => $inbox->id, 'body' => 'Hello', 'files' => []]);
    }
}
