<?php

declare(strict_types=1);

namespace Domain\TestExtension\Tests;

use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Exceptions\InboxRefused;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\TestExtension\Commands\CreateTestNote\CreateTestNoteCommand;
use Domain\TestExtension\Data\CreateNoteData;
use Domain\TestExtension\Messages\NotesMessageGuard;
use Domain\TestExtension\TestExtensionDomain;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * An extension keeps agents from writing while its quiet note stands.
 */
#[TestSubject(NotesMessageGuard::class)]
final class NotesMessageGuardTest extends EngineTestCase
{
    use SeedsAccounts;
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

    public function test_an_agent_writes_until_the_quiet_note_stands(): void
    {
        $user = $this->actor();
        $agent = $this->agentActor();
        $inbox = $this->inboxWith($user, $agent);
        $inboxes = $this->domain(InboxesApi::class);

        $this->asActor($agent, fn () => $inboxes->send($inbox->id, 'Before.'));

        $this->asActor($user, fn () => $this->dispatch(
            new CreateTestNoteCommand(CreateNoteData::new(__('test_extension.quiet_note'))),
        ));

        $this->expectException(InboxRefused::class);

        $this->asActor($agent, fn () => $inboxes->send($inbox->id, 'After.'));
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
