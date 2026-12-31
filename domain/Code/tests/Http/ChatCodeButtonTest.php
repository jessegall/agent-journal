<?php

declare(strict_types=1);

namespace Domain\Code\Tests\Http;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Chat\ChatDomain;
use Domain\Code\Http\ChatCodeButton;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Projects\Tests\Support\SeedsAgentProjects;
use Domain\Projects\Tests\Support\SeedsNativeHosts;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ChatCodeButton::class)]
#[RequiresOptionalDomain(ChatDomain::class)]
final class ChatCodeButtonTest extends EngineTestCase
{
    use SeedsAgentProjects;
    use SeedsInbox;
    use SeedsNativeHosts;

    public function test_a_chat_whose_agent_works_in_a_project_has_the_button(): void
    {
        $user = $this->actor();
        $agent = $this->agentWithProjects($this->readyProject());

        $this->mountedRunOf($agent, 'claude');

        $chat = $this->openInbox('Talk', [$user, $agent]);

        $this->get("/chats/{$chat->id}")->assertInertia(static fn (AssertableInertia $page) => $page
            ->has('headerActions', 1)
            ->where('headerActions.0.href', route('code.chat', $chat->id))
            ->where('headerActions.0.icon', 'code')
            ->etc());
    }

    public function test_a_chat_without_a_project_has_none(): void
    {
        $chat = $this->openInbox('Talk', [$this->actor()]);

        $this->get("/chats/{$chat->id}")->assertInertia(static fn (AssertableInertia $page) => $page
            ->where('headerActions', [])
            ->etc());
    }
}
