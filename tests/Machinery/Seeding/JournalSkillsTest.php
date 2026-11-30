<?php

declare(strict_types=1);

namespace Tests\Machinery\Seeding;

use App\Agents\Drivers\ClaudeCode\ClaudeCodeSkills;
use App\Hooks\Enums\ContextStartType;
use App\Models\Agents\AgentSession;
use App\Models\Runs\ProcessOutput;
use App\Models\Skills\SkillGeneration;
use App\Models\Skills\SkillReadEntry;
use App\Processes\Values\PartKey;
use App\Skills\Values\SectionDraft;
use App\Skills\Values\SkillDraft;
use Tests\Support\Agents\TestAgent;
use Tests\Support\Agents\TestSession;
use Tests\Support\CommitsHookRows;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\Support\Seeding\TestJournal;
use Tests\TestCase;

/**
 * The journal makes a skill and builds it into a generation, checks a session's handed skills, and admits a process
 * run for an agent with a started part.
 */
#[TestsMachinery(TestJournal::class)]
final class JournalSkillsTest extends TestCase
{
    use CommitsHookRows;

    /**
     * The skill and run commands commit for real, so these tables are emptied around each test.
     */
    protected const array TABLES = [
        'skill_generations', 'skill_requests', 'skill_revisions', 'skills', 'number_groups',
        'command_receipts', 'process_runs', 'part_runs', 'skill_reads',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner()->agent('Writer');
    }

    public function test_a_skill_is_made_and_built_into_the_generation(): void
    {
        $this->journal->skill('user-review-notes', new SkillDraft(
            'Review notes',
            'Read before reviewing.',
            [new SectionDraft('notes', 'Notes', 'Read the diff first.')],
            '',
        ));

        $this->journal->refreshSkills();

        $generation = SkillGeneration::findLatestReady();
        $this->assertNotNull($generation);
        $this->assertNotNull($generation->entry('user-review-notes'));

        $this->assertSame(1, $this->journal->skillRevisionOf('user-review-notes')->revision);
    }

    public function test_a_refresh_builds_one_ready_generation_the_session_row_can_be_checked_against(): void
    {
        $this->journal->refreshSkills();

        $generation = SkillGeneration::findLatestReady();
        $this->assertNotNull($generation);

        $session = $this->journal->sessionOf('Writer');
        $session->recordSkills($generation, ['journal']);

        $this->journal->assertSkillsHanded($session, $generation, ['journal']);
    }

    public function test_an_agents_session_is_handed_the_ready_generation(): void
    {
        $this->journal->refreshSkills()->actAs('Owner');

        $this->journal->withAgent('Writer', fn (TestAgent $writer) => $writer
            ->session(fn (TestSession $session) => $session->handSkills()));
        $session = AgentSession::findById($this->journal->sessionOf('Writer')->id);

        $this->assertSame(SkillGeneration::findLatestReady()?->id, $session->skill_generation_id);
    }

    public function test_a_finished_skill_show_call_records_the_read_for_the_session(): void
    {
        $this->journal->refreshSkills()->actAs('Owner');
        $this->journal->withAgent('Writer', fn (TestAgent $writer) => $writer
            ->session(fn (TestSession $session) => $session->handSkills()));
        $session = AgentSession::findById($this->journal->sessionOf('Writer')->id);
        $key = $session->skill_keys[0];

        $this->journal->withAgent('Writer', fn (TestAgent $writer) => $writer
            ->session(fn (TestSession $session) => $session
                ->finishToolCall('Skill', ['skill' => ClaudeCodeSkills::PLUGIN_NAME.':'.$key])));

        $this->assertCount(1, SkillReadEntry::findLatestOfSession($session->id, 10));
    }

    public function test_a_context_start_answers_the_reminders_its_boundary_added(): void
    {
        $this->journal->refreshSkills()->actAs('Owner');
        $this->journal->withAgent('Writer', fn (TestAgent $writer) => $writer->session(
            fn (TestSession $session) => $this->assertIsList(
                $session->handSkills()->startContext(ContextStartType::Start)->reminders(),
            ),
        ));
    }

    public function test_a_created_process_run_is_given_back_and_still_found_by_its_name(): void
    {
        $run = $this->journal->actAs('Writer')->createProcessRun('Read', 'cat composer.json');

        $this->assertTrue($run->is($this->journal->processRunCalled('Read')));
    }

    public function test_an_admitted_process_run_is_not_yet_taken_by_a_runner(): void
    {
        $created = $this->journal->actAs('Writer')->createAdmittedProcessRun('Read', 'cat composer.json');
        $named = $this->journal->admittedProcessRun('Check', 'cat composer.json')->processRunCalled('Check');

        $this->assertSame([true, true], [$created->isUnclaimed(), $named->isUnclaimed()]);
    }

    public function test_a_process_run_is_admitted_for_the_agent_with_its_part_started(): void
    {
        $this->journal->actAs('Writer')->processRun('Read', 'cat composer.json')->runningPart(
            'Read',
            new PartKey(1, 1, 'cat'),
        );

        $part = $this->journal->partOf('Read', 1);
        $this->assertSame(
            ['test host', $this->journal->processRunCalled('Read')->id],
            [$part->host, $part->process_run_id],
        );
    }

    public function test_a_run_that_went_on_past_its_wait_has_an_output_number(): void
    {
        $this->journal->actAs('Writer')->processRun('Read', 'cat composer.json')->outputNumbered('Read');

        $this->assertSame(
            $this->journal->processRunCalled('Read')->id,
            ProcessOutput::findOfRun($this->journal->processRunCalled('Read')->id)?->process_run_id,
        );
    }
}
