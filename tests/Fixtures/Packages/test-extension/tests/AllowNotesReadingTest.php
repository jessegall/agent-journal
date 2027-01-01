<?php

declare(strict_types=1);

namespace Domain\TestExtension\Tests;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Plans\Contracts\PlansApi;
use Domain\Plans\Enums\PlanStatus;
use Domain\Plans\Exceptions\PlanRefused;
use Domain\Plans\Models\AheadApproval;
use Domain\TestExtension\Commands\AllowNotesReading\AllowNotesReadingCommand;
use Domain\TestExtension\Commands\CreateTestNote\CreateTestNoteCommand;
use Domain\TestExtension\Data\AllowNotesReadingData;
use Domain\TestExtension\Data\CreateNoteData;
use Domain\TestExtension\Models\Note;
use Domain\TestExtension\TestExtensionDomain;
use Illuminate\Support\Str;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(AllowNotesReadingCommand::class)]
final class AllowNotesReadingTest extends EngineTestCase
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

    public function test_the_button_of_a_user_keeps_a_yes_about_the_note(): void
    {
        $user = $this->actor();
        $note = $this->dispatch(new CreateTestNoteCommand(CreateNoteData::new('Buy milk')));

        $id = $this->allow($note->id);

        $this->assertSame($user->actorId(), AheadApproval::query()->findOrFail($id)->actor_id);
    }

    public function test_only_an_agent_that_may_change_the_note_writes_a_plan_with_the_yes(): void
    {
        $user = $this->actor();
        $note = $this->dispatch(new CreateTestNoteCommand(CreateNoteData::new('Buy milk')));
        $id = $this->allow($note->id);

        $yes = [
            'approvalId' => $id,
            'subject' => RecordReference::to(Note::class, $note->id),
        ];

        $this->actor();

        $stranger = $this->agentActor();

        try {
            $this->write($stranger, $yes);

            $this->fail('The plan of a stranger was written.');
        } catch (PlanRefused) {
        }

        $this->actingAs($user);

        $this->current()->actAs($user);

        $agent = $this->agentActor();

        $this->assertSame(PlanStatus::Approved, $this->write($agent, $yes));
    }

    /**
     * @param  Actor  $agent
     * @param  array{approvalId: string, subject: RecordReference}  $yes
     */
    private function write(Actor $agent, array $yes): PlanStatus
    {
        $phases = [[
            'title' => 'Read',
            'goal' => 'Read.',
            'tasks' => [[
                'title' => 'Read it',
                'brief' => 'Read.',
            ]],
        ]];

        $ahead = new Some($yes);

        return $this->domain(PlansApi::class)
            ->write($agent->actorId(), 'Read', 'Read.', 'none', $phases, ahead: $ahead)
            ->status;
    }

    /**
     * Says yes about the note, and gives the id of the yes from the note the command creates.
     */
    private function allow(string $noteId): string
    {
        $this->dispatch(new AllowNotesReadingCommand(new AllowNotesReadingData($noteId)));

        return Str::afterLast(Note::newestFirst()->firstOrFail()->title, ' ');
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
