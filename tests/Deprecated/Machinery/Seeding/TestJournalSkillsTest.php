<?php

declare(strict_types=1);

namespace Tests\Deprecated\Machinery\Seeding;

use App\Deprecated\Drivers\Hooks\Enums\ContextStartType;
use App\Deprecated\Processes\Dtos\SegmentKey;
use App\Deprecated\Processes\Models\ProcessOutput;
use App\Deprecated\Skills\Dtos\SectionDraft;
use App\Deprecated\Skills\Dtos\SkillDraft;
use App\Deprecated\Skills\Enums\GenerationStatus;
use App\Deprecated\Skills\Models\SkillGeneration;
use Tests\Deprecated\Support\Agents\TestAgent;
use Tests\Deprecated\Support\Agents\TestSession;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsMachinery;
use Tests\Deprecated\Support\Seeding\TestJournal;
use Tests\Deprecated\TestCase;

/**
 * The journal makes a skill and builds it into a generation, checks a session's handed skills, and admits a process
 * run for an agent with a started segment.
 */
#[TestsMachinery(TestJournal::class)]
final class TestJournalSkillsTest extends TestCase
{
    use CommitsHookRecords;

    /**
     * The skill and run commands commit for real, so these tables are emptied around each test.
     */
    protected const array TABLES = [
        'skill_generations', 'skill_requests', 'skill_revisions', 'skills', 'number_groups',
        'shell_receipts', 'process_runs', 'segment_runs', 'skill_reads',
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

        $generation = SkillGeneration::query()->inState(GenerationStatus::Ready)->newestFirst()->firstOrFail();
        $this->assertNotNull($generation->entry('user-review-notes'));

        $this->assertSame(1, $this->journal->skillRevisionOf('user-review-notes')->revision);
    }

    public function test_a_context_start_replies_the_reminders_its_boundary_added(): void
    {
        $this->journal->refreshSkills()->actAs('Owner');
        $this->journal->withAgent('Writer', fn (TestAgent $writer) => $writer->session(
            fn (TestSession $session) => $this->assertIsList(
                $session->startContext(ContextStartType::Start)->context(),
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

    public function test_a_process_run_is_admitted_for_the_agent_with_its_segment_started(): void
    {
        $this->journal->actAs('Writer')->processRun('Read', 'cat composer.json')->runningSegment(
            'Read',
            new SegmentKey(1, 1, 'cat'),
        );

        $segment = $this->journal->segmentOf('Read', 1);
        $this->assertSame(
            [TestJournal::PROCESS_HOST, $this->journal->processRunCalled('Read')->id],
            [$segment->host, $segment->process_run_id],
        );
    }

    public function test_a_run_that_went_on_past_its_wait_has_an_output_number(): void
    {
        $this->journal->actAs('Writer')->processRun('Read', 'cat composer.json')->outputNumbered('Read');

        $expected = $this->journal->processRunCalled('Read')->id;
        $actual = ProcessOutput::query()->ofRun($this->journal->processRunCalled('Read')->id)->first()?->process_run_id;
        $this->assertSame(
            $expected,
            $actual,
        );
    }
}
