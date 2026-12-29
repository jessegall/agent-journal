<?php

declare(strict_types=1);

namespace Tests\Chat;

use Domain\Chat\Entries\BulkMessageReader;
use Domain\Chat\Enums\MessageDelivery;
use Domain\Chat\Models\ChatMark;
use Domain\Chat\Tests\Support\SendsBulkMessages;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Terminals\Commands\DisconnectTerminalChat\DisconnectTerminalChatCommand;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Tests\Concerns\StartsTerminalChats;
use Illuminate\Support\Facades\Bus;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(BulkMessageReader::class)]
final class BulkMessageReaderOfDomainsTest extends EngineTestCase
{
    use SendsBulkMessages;
    use StartsTerminalChats;

    private AgentContract $offline;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Bus::fake();

        $actorId = $this->startedChat()->actorId;
        $terminal = TerminalChat::query()->forAgent($actorId)->firstOrFail();

        $this->offline = $this->domain(AgentsApi::class)->findFirst(AgentFilters::forActors([$actorId]))->get();

        $this->dispatch(new DisconnectTerminalChatCommand($terminal->id));
    }

    public function test_a_message_waits_for_an_agent_whose_terminal_is_closed_and_is_delivered_to_the_others(): void
    {
        $this->openSenderChatOf($this->current()->actor());
        $this->sendToAll([$this->offline, $this->otherAgent()]);

        $marks = ChatMark::query()->inInbox($this->chatId)->standingInChat()->get();
        $receivers = array_merge(...array_values($this->app->make(BulkMessageReader::class)->receiversOf($marks)));

        $this->assertSame(
            [MessageDelivery::Waiting, MessageDelivery::Delivered],
            array_column($receivers, 'delivery'),
        );
    }
}
