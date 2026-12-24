<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Listeners;

use App\Engine\Records\RecordReference;
use Domain\Chat\Models\ChatMark;
use Domain\Chat\Models\DockItem;
use Domain\Profiles\Listeners\ShowAddressRequest;
use Domain\Profiles\Tests\Support\SeedsAddressRequests;
use Tests\Support\Attributes\ListenerTest;
use Tests\Support\EngineTestCase;

#[ListenerTest(ShowAddressRequest::class)]
final class ShowAddressRequestTest extends EngineTestCase
{
    use SeedsAddressRequests;

    public function test_a_request_is_one_docked_card_in_the_chat_of_its_agent_however_often_it_comes(): void
    {
        $record = RecordReference::of($this->requestedServer());

        $this->sendAccess(['addresses' => [self::SERVER]])->assertHasNoErrors();

        $this->assertSame(1, ChatMark::query()->inInbox($this->chatId)->forRecord($record)->count());
        $this->assertSame(1, DockItem::query()->openIn($this->chatId)->openOfRecord($record)->count());
    }

    public function test_another_agent_that_requests_the_same_has_the_card_in_its_own_chat_too(): void
    {
        $record = RecordReference::of($this->requestedServer());
        $other = $this->agentActor();
        $chatId = $this->chatWith($other);

        $this->sendAccessAs($other, $chatId, ['addresses' => [self::SERVER]])->assertHasNoErrors();

        $this->assertSame(1, DockItem::query()->openIn($chatId)->openOfRecord($record)->count());
    }
}
