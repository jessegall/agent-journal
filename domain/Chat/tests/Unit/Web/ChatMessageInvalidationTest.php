<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Unit\Web;

use App\Deprecated\Http\Navigation\Contracts\AgentActivityUpdate;
use Domain\Chat\ChatDomain;
use Domain\Chat\Events\ChatMessageChanged;
use Domain\Chat\Http\Enums\ChatPageData;
use Tests\Deprecated\Support\DomainBoot;
use Tests\Deprecated\TestCase;

/**
 * A change to a chat's entries rereads that chat's messages alone: it names the chat's own messages event, hands the
 * page the id of the entry that changed, and is no agent activity, which would read the whole chat again.
 */
final class ChatMessageInvalidationTest extends TestCase
{
    private const string INBOX = '01jd8x0g9m3qz6v4k2t7r5w1ce';

    private const string ENTRY = '01jd8x0g9m3qz6v4k2t7r5w1cf';

    /**
     * The domains this test uses beside core.
     */
    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(ChatDomain::class);
    }

    public function test_a_chat_message_change_rereads_only_that_chats_messages(): void
    {
        $change = new ChatMessageChanged(self::INBOX, self::ENTRY);

        $this->assertNotInstanceOf(AgentActivityUpdate::class, $change);
        $this->assertSame(ChatPageData::Messages->eventNameFor(self::INBOX), $change->eventName());
        $this->assertSame(['latestChatMessageId' => self::ENTRY], $change->deliveredProps());
    }
}
