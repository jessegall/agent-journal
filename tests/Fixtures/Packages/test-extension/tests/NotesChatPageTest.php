<?php

declare(strict_types=1);

namespace Domain\TestExtension\Tests;

use Domain\Chat\Contracts\ChatConversations;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\TestExtension\Http\Pages\NotesChatPage;
use Domain\TestExtension\TestExtensionDomain;
use Inertia\Testing\AssertableInertia;
use Override;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(NotesChatPage::class)]
final class NotesChatPageTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsInbox;

    public function test_it_shows_the_conversation_of_the_chat_its_address_names(): void
    {
        $chatId = $this->inboxWith($this->actor())->id;

        $this->get(route('test-notes.chat', $chatId))->assertInertia(static fn (AssertableInertia $page) => $page
            ->component('test-notes/Chat')
            ->where('conversation.key', $chatId)
            ->has('entries')
            ->etc());

        $this->assertThrows(
            fn () => $this->get(route('test-notes.chat', 'no-such-chat')),
            NotFoundHttpException::class,
        );
    }

    public function test_a_chat_the_viewer_may_not_see_is_not_found(): void
    {
        $user = $this->actor();
        $chatId = $this->inboxWith($user)->id;

        $this->actor();
        $stranger = $this->agentActor();
        $this->current()->actAs($user);

        $conversations = $this->app->make(ChatConversations::class);

        $conversations->of($chatId);

        $this->assertThrows(
            fn () => $this->asActor($stranger, fn () => $conversations->of($chatId)),
            NotFoundHttpException::class,
        );
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function extraDomains(): array
    {
        return [TestExtensionDomain::class];
    }
}
