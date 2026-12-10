<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Skills;

use App\Deprecated\Resolvers\Agents\AgentSessionResolver;
use App\Deprecated\Sessions\Events\SessionSkillsHanded;
use App\Deprecated\Skills\Commands\HandSessionSkills\HandSessionSkillsCommand;
use App\Deprecated\Skills\Dtos\SectionDraft;
use App\Deprecated\Skills\Dtos\SkillDraft;
use App\Deprecated\Skills\Enums\GenerationStatus;
use App\Deprecated\Skills\Models\SkillGeneration;
use App\Deprecated\Skills\SessionSkillService;
use App\Deprecated\Support\Files\Contracts\FileService;
use App\Deprecated\Support\Files\Dtos\FilePath;
use App\Deprecated\Support\Files\Enums\RootFolder;
use Illuminate\Support\Facades\Event;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\Files\UsesTemporaryRootFolders;
use Tests\Deprecated\TestCase;

/**
 * A session is handed its skills at every run start: the newest generation's selected skills, recorded and written
 * into its folder, one SKILL.md each, naming the mandatory ones; a newer generation reaches the next run, with none
 * the folder is empty, and an ended session's folder is removed.
 */
#[TestsCommand(HandSessionSkillsCommand::class)]
final class HandSessionSkillsTest extends TestCase
{
    use CommitsHookRecords;
    use UsesTemporaryRootFolders;

    /**
     * The skill and refresh commands commit for real, so these tables are emptied around each test.
     */
    protected const array TABLES = ['skill_generations', 'skill_requests', 'skill_revisions', 'skills', 'shell_receipts'];

    private const string KEY = 'user-review-notes';

    protected function setUp(): void
    {
        parent::setUp();

        $this->useTemporaryFolderFor(RootFolder::SessionSkills);
        $this->journal->owner()->agent('Writer');
    }

    public function test_a_session_is_handed_the_selected_skills_of_the_newest_generation_once(): void
    {
        $this->journal->skill(self::KEY, new SkillDraft(
            'Review notes',
            'Read before reviewing.',
            [new SectionDraft('notes', 'Notes', 'Read the diff first.')],
            '',
        ))->refreshSkills();
        $session = $this->journal->sessionCalled('Writer');
        $generation = SkillGeneration::query()->inState(GenerationStatus::Ready)->newestFirst()->firstOrFail();

        $folder = $this->journal->handSkillsTo($session);
        $this->journal->handSkillsTo($session->refresh());

        $handed = AgentSessionResolver::one($session->id)->resolve();
        $this->assertSame($generation->id, $handed->skill_generation_id);
        $this->assertContains(self::KEY, $handed->skill_keys);
        $expected = $generation->entry(self::KEY)?->markdown;
        $actual = $this->app->make(FileService::class)->read($folder->child(self::KEY.'/SKILL.md'));
        $this->assertSame(
            $expected,
            $actual,
        );
    }

    public function test_the_next_run_is_written_the_skills_of_a_newer_generation(): void
    {
        $notes = [new SectionDraft('notes', 'Notes', 'Read the diff first.')];
        $this->journal->skill(self::KEY, new SkillDraft('Review notes', 'Read before reviewing.', $notes, ''))->refreshSkills();
        $session = $this->journal->sessionCalled('Writer');
        $this->journal->handSkillsTo($session);
        $this->journal->actAs('Owner')
            ->skill('user-release-notes', new SkillDraft('Release notes', 'Read before a release.', $notes, ''))
            ->refreshSkills();
        $newer = SkillGeneration::query()->inState(GenerationStatus::Ready)->newestFirst()->firstOrFail();

        $folder = $this->journal->handSkillsTo($session->refresh());

        $this->assertSame($newer->id, AgentSessionResolver::one($session->id)->resolve()->skill_generation_id);
        $expected = $newer->entry('user-release-notes')?->markdown;
        $actual = $this->app->make(FileService::class)->read($folder->child('user-release-notes/SKILL.md'));
        $this->assertSame(
            $expected,
            $actual,
        );
    }

    public function test_the_hand_names_which_of_its_skills_are_mandatory(): void
    {
        $this->journal->refreshSkills();
        $session = $this->journal->sessionCalled('Writer');

        Event::fake([SessionSkillsHanded::class]);

        $this->journal->handSkillsTo($session);

        Event::assertDispatched(SessionSkillsHanded::class, self::namesJournalMandatory(...));
    }

    public function test_without_a_ready_generation_the_folder_is_made_and_nothing_is_handed(): void
    {
        $session = $this->journal->sessionCalled('Writer');

        $folder = $this->journal->handSkillsTo($session);

        $this->assertNull(AgentSessionResolver::one($session->id)->resolve()->skill_generation_id);
        $this->assertEquals(FilePath::in(RootFolder::SessionSkills, $session->id), $folder);
        $this->assertTrue($this->app->make(FileService::class)->isFolder($folder));
    }

    public function test_an_ended_sessions_folder_is_removed(): void
    {
        $session = $this->journal->sessionCalled('Writer');
        $folder = $this->journal->handSkillsTo($session);

        $this->service()->remove($session->id);

        $this->assertFalse($this->app->make(FileService::class)->isFolder($folder));
    }

    private function service(): SessionSkillService
    {
        return $this->app->make(SessionSkillService::class);
    }

    /**
     * Whether the handed skills name the journal skill mandatory, and every mandatory key among the handed keys.
     */
    private static function namesJournalMandatory(SessionSkillsHanded $handed): bool
    {
        return in_array('journal', $handed->mandatoryKeys, true) && array_diff($handed->mandatoryKeys, $handed->keys) === [];
    }
}
