<?php

declare(strict_types=1);

namespace Domain\TestExtension\Tests;

use App\Drivers\Claude\TerminalDriver;
use Domain\Chat\Tests\Support\SeedsToolCalls;
use Domain\Core\Agents\Tests\Support\RecordsNativeChildren;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\TestExtension\Commands\CreateTestNote\CreateTestNoteCommand;
use Domain\TestExtension\Data\CreateNoteData;
use Domain\TestExtension\Http\Pages\NotesAgentPage;
use Domain\TestExtension\TestExtensionDomain;
use Inertia\Testing\AssertableInertia;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * A page of an extension reads along with an agent.
 */
#[TestSubject(NotesAgentPage::class)]
final class NotesAgentPageTest extends EngineTestCase
{
    use RecordsNativeChildren;
    use SeedsAccounts;
    use SeedsInbox;
    use SeedsToolCalls;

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

    public function test_it_shows_what_the_agent_did_to_who_may_read_it_alone(): void
    {
        $host = $this->host();
        $user = $this->current()->actor();
        $chatId = $this->inboxWith($user, $host)->id;
        $runId = $this->startChatRun($host, $chatId, driver: TerminalDriver::class);

        $this->play($runId, 'claude', 'subagent start');
        $this->play($runId, 'claude', 'subagent tool call');

        $child = $this->newestChildIn($chatId);
        $address = route('test-notes.agent', $child->id);

        $this->get($address)->assertInertia(static fn (AssertableInertia $page) => $page
            ->component('test-notes/Agent')
            ->has('agentActivity', 1)
            ->has('agentTalk', 1)
            ->missing('childCalls')
            ->etc());

        $this->actingAs($this->newActor());

        $this->get($address)->assertInertia(static fn (AssertableInertia $page) => $page
            ->has('agentActivity', 0)
            ->has('agentTalk', 0)
            ->etc());
    }

    public function test_it_lists_what_the_agent_asked_of_the_viewer_and_no_one_else_s(): void
    {
        $host = $this->host();
        $user = $this->current()->actor();
        $chatId = $this->inboxWith($user, $host)->id;
        $runId = $this->startChatRun($host, $chatId, driver: TerminalDriver::class);

        $this->play($runId, 'claude', 'subagent start');

        $child = $this->newestChildIn($chatId);

        $this->dispatch(new CreateTestNoteCommand(CreateNoteData::new('Which shelf?')));
        $this->asActor($child, fn () => $this->dispatch(new CreateTestNoteCommand(CreateNoteData::new('Which milk?'))));

        $this->get(route('test-notes.agent', $child->id))->assertInertia(static fn (AssertableInertia $page) => $page
            ->where('agentWaiting', ['Which milk?'])
            ->etc());

        $this->get(route('test-notes.agent', 'no-such-agent'))->assertInertia(static fn (AssertableInertia $page) => $page
            ->where('agentWaiting', [])
            ->etc());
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
