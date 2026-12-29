<?php

declare(strict_types=1);

namespace Domain\TestExtension\Tests;

use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Events\AgentMessageRefused;
use Domain\TestExtension\Listeners\KeepRefusedMessage;
use Domain\TestExtension\Models\Note;
use Domain\TestExtension\TestExtensionDomain;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * An extension keeps its own list of what agents were refused.
 */
#[TestSubject(KeepRefusedMessage::class)]
final class KeepRefusedMessageTest extends EngineTestCase
{
    use SeedsAccounts;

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

    public function test_a_refusal_is_kept_as_a_note(): void
    {
        $agent = $this->agentActor();

        $this->asActor($agent, static fn () => event(new AgentMessageRefused($agent->actorId(), 'Not here.')));

        $this->assertSame(
            __('test_extension.note_of_refusal', ['reason' => 'Not here.']),
            Note::query()->sole()->title,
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
