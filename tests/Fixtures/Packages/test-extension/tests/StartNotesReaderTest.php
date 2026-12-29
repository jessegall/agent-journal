<?php

declare(strict_types=1);

namespace Domain\TestExtension\Tests;

use App\Engine\Sessions\CurrentRun;
use App\Engine\Sessions\Models\DriverRun;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Resources\AgentResource;
use Domain\Delegation\Tests\Support\DispatchesAgents;
use Domain\TestExtension\Commands\CreateTestNote\CreateTestNoteCommand;
use Domain\TestExtension\Commands\StartNotesReader\StartNotesReaderCommand;
use Domain\TestExtension\Data\CreateNoteData;
use Domain\TestExtension\Data\StartNotesReaderData;
use Domain\TestExtension\TestExtensionDomain;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * An agent starts a child agent through an extension.
 */
#[TestSubject(StartNotesReaderCommand::class)]
final class StartNotesReaderTest extends EngineTestCase
{
    use DispatchesAgents;

    private const string QUESTION = 'What do I buy?';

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

    public function test_the_child_agent_gets_the_notes_and_the_question_and_starts_once(): void
    {
        [$host] = $this->hostWithCheckout();

        $this->dispatch(new CreateTestNoteCommand(CreateNoteData::new('Buy milk')));

        $data = new StartNotesReaderData($this->readerProfile(), self::QUESTION);
        $runId = $this->mountedRunOf($host, 'claude');

        $this->startAs($host, $runId, $data);
        $this->startAs($host, $runId, $data);

        $child = Agent::query()->whereNotNull('parent_id')->sole();

        $this->assertSame($host->id, $child->parent_id->get());
        $this->assertSame(__('test_extension.reader.role'), $child->role->get());

        $this->assertDatabaseHas('messages', [
            'body' => __('test_extension.reader.work', [
                'notes' => 'Buy milk',
                'question' => self::QUESTION,
            ]),
        ]);
    }

    /**
     * Starts the child agent as the host, from inside its run.
     */
    private function startAs(AgentResource $host, string $runId, StartNotesReaderData $data): void
    {
        $this->asActor($host, function () use ($runId, $data): void {
            $this->app->make(CurrentRun::class)->enter(DriverRun::query()->findOrFail($runId)->asResource());

            $this->dispatch(new StartNotesReaderCommand($data));
        });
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
