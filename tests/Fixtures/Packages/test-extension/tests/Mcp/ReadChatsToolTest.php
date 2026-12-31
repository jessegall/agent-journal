<?php

declare(strict_types=1);

namespace Domain\TestExtension\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\TestExtension\Mcp\Tools\ReadChatsTool;
use Domain\TestExtension\TestExtensionDomain;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * The tool of an extension that reads the newest words of several chats.
 */
#[TestSubject(ReadChatsTool::class)]
final class ReadChatsToolTest extends EngineTestCase
{
    use SeedsInbox;

    /**
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('migrate', [
            '--path' => new TestExtensionDomain()->migrations(),
            '--realpath' => true,
        ]);
    }

    public function test_the_words_of_the_chats_the_caller_is_in_are_read(): void
    {
        $writer = $this->actor();
        $first = $this->inboxWith($writer);
        $second = $this->inboxWith($writer);

        $this->domain(InboxesApi::class)->send($first->id, 'Alpha');
        $this->domain(InboxesApi::class)->send($second->id, 'Beta');

        $arguments = ['chats' => [$first->id, $second->id]];

        JournalServer::tool(ReadChatsTool::class, $arguments)->assertSee('Alpha')->assertSee('Beta');

        $stranger = $this->newActor();

        $this->asActor($stranger, static fn () => JournalServer::tool(ReadChatsTool::class, $arguments)
            ->assertSee(__('test_extension.tools.read_chats.nothing')));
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
