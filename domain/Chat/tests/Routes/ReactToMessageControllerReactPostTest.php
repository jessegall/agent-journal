<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Routes;

use App\Deprecated\Support\Data\RecordIdentity;
use App\Messages\Commands\SendMessage\SendMessageCommand;
use App\Messages\Models\Message;
use Domain\Chat\ChatDomain;
use Domain\Chat\Commands\ReactToMessage\ReactToMessageCommand;
use Domain\Chat\Tests\Fixtures\ChatFixtureBuilder;
use Illuminate\Support\Str;
use Tests\Deprecated\Support\DomainBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

/**
 * The owner reacts to an agent's message in their chat, with the payload the page records.
 */
#[TestsRoute('POST', 'chat.react')]
final class ReactToMessageControllerReactPostTest extends GuardedRouteEntryTestCase
{
    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(ChatDomain::class);
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $start = $journal->owner()->signedStart('Ada');
        $chats = $journal->fixtures(ChatFixtureBuilder::class)->pairChatBetween('Owner', 'Ada');
        $inbox = $chats->pairChatOf('Owner', 'Ada');

        $messageId = $journal->actAsAgentIds($start->agent->id, $start->session->id)
            ->run(new SendMessageCommand($inbox->id, 'Which port?'))->get()->id;

        $journal->actAs('Owner');

        return RouteCall::recorded('chat-react', [
            '01JPAGEREQUESTINBOX0000000' => $inbox->id,
            '01JPAGEREQUESTMESSAGE00000' => $messageId,
        ])
            ->reply(ReactToMessageCommand::class, RecordIdentity::read(new Message()->getMorphClass(), strtolower((string) Str::ulid())))
            ->expects(ReactToMessageCommand::class, ['messageId' => $messageId, 'emoji' => '👍']);
    }
}
