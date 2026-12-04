<?php

declare(strict_types=1);

namespace Tests\Machinery\Skills;

use App\Agents\Models\AgentSession;
use App\Sessions\Events\SessionSkillsHanded;
use App\Skills\Dtos\SectionDraft;
use App\Skills\Dtos\SkillDraft;
use App\Skills\Models\SkillGeneration;
use App\Skills\SessionSkillService;
use App\Support\Files\Contracts\Files;
use App\Support\Files\Dtos\FilePath;
use App\Support\Files\Enums\Place;
use Tests\Support\CommitsHookRows;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\Support\Files\UsesTemporaryPlaces;
use Tests\TestCase;

/**
 * A session is handed its skills at every start of a run: the newest ready generation's skills its profile selects,
 * recorded on the session and written into its folder again, one SKILL.md per skill, the hand naming its mandatory
 * ones; a newer generation reaches the next run, with no generation the folder is empty, and an ended session's folder
 * is removed.
 */
#[TestsMachinery(SessionSkillService::class)]
final class SessionSkillServiceTest extends TestCase
{
    use CommitsHookRows;
    use UsesTemporaryPlaces;

    /**
     * The skill and refresh commands commit for real, so these tables are emptied around each test.
     */
    protected const array TABLES = ['skill_generations', 'skill_requests', 'skill_revisions', 'skills', 'shell_receipts'];

    private const string KEY = 'user-review-notes';

    protected function setUp(): void
    {
        parent::setUp();

        $this->placeInTemporaryFolder(Place::SessionSkills);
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
        $generation = SkillGeneration::findLatestReady();

        $folder = $this->service()->hand($session);
        $this->service()->hand($session->refresh());

        $handed = AgentSession::findById($session->id);
        $this->assertSame($generation?->id, $handed->skill_generation_id);
        $this->assertContains(self::KEY, $handed->skill_keys);
        $this->assertSame(
            $generation?->entry(self::KEY)?->markdown,
            $this->app->make(Files::class)->read($folder->child(self::KEY.'/SKILL.md')),
        );
    }

    public function test_the_next_run_is_written_the_skills_of_a_newer_generation(): void
    {
        $notes = [new SectionDraft('notes', 'Notes', 'Read the diff first.')];
        $this->journal->skill(self::KEY, new SkillDraft('Review notes', 'Read before reviewing.', $notes, ''))->refreshSkills();
        $session = $this->journal->sessionCalled('Writer');
        $this->service()->hand($session);
        $this->journal->actAs('Owner')
            ->skill('user-release-notes', new SkillDraft('Release notes', 'Read before a release.', $notes, ''))
            ->refreshSkills();
        $newer = SkillGeneration::findLatestReady();

        $folder = $this->service()->hand($session->refresh());

        $this->assertSame($newer?->id, AgentSession::findById($session->id)->skill_generation_id);
        $this->assertSame(
            $newer?->entry('user-release-notes')?->markdown,
            $this->app->make(Files::class)->read($folder->child('user-release-notes/SKILL.md')),
        );
    }

    public function test_the_hand_names_which_of_its_skills_are_mandatory(): void
    {
        $this->journal->refreshSkills();
        $session = $this->journal->sessionCalled('Writer');

        $this->service()->hand($session);

        $handed = array_values(array_filter($session->takeRaisedEvents(), fn (object $event) => $event instanceof SessionSkillsHanded));
        $this->assertContains('journal', $handed[0]->mandatoryKeys);
        $this->assertSame([], array_values(array_diff($handed[0]->mandatoryKeys, $handed[0]->keys)));
    }

    public function test_without_a_ready_generation_the_folder_is_made_and_nothing_is_handed(): void
    {
        $session = $this->journal->sessionCalled('Writer');

        $folder = $this->service()->hand($session);

        $this->assertNull(AgentSession::findById($session->id)->skill_generation_id);
        $this->assertEquals(FilePath::in(Place::SessionSkills, $session->id), $folder);
        $this->assertTrue($this->app->make(Files::class)->isFolder($folder));
    }

    public function test_an_ended_sessions_folder_is_removed(): void
    {
        $session = $this->journal->sessionCalled('Writer');
        $folder = $this->service()->hand($session);

        $this->service()->remove($session->id);

        $this->assertFalse($this->app->make(Files::class)->isFolder($folder));
    }

    private function service(): SessionSkillService
    {
        return $this->app->make(SessionSkillService::class);
    }
}
