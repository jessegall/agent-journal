<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Unit\Requests;

use Domain\Chat\Http\Requests\ConversationRequest;
use PHPUnit\Framework\TestCase;

/**
 * A chat page's request reads where the dock's next page starts from the chat's own header, never from the address.
 */
final class ConversationRequestTest extends TestCase
{
    public function test_the_dock_token_comes_from_the_chats_header(): void
    {
        $request = ConversationRequest::create('/chat/agents/agent-2?dock=from-the-address');
        $request->headers->set('X-Journal-Chat-Dock', 'page-2');

        $this->assertSame('page-2', $request->dockToken());
    }

    public function test_a_request_without_the_header_starts_the_dock_at_its_first_page(): void
    {
        $request = ConversationRequest::create('/chat/agents/agent-2?dock=from-the-address');

        $this->assertNull($request->dockToken());
    }
}
