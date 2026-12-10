<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Skills;

use App\Deprecated\Skills\Commands\RequestSkillRead\RequestSkillReadCommand;
use App\Deprecated\Skills\Data\RequestedSkillRead;
use App\Deprecated\Skills\Dtos\SectionDraft;
use App\Deprecated\Skills\Dtos\SkillDraft;
use App\Deprecated\Skills\Enums\GenerationStatus;
use App\Deprecated\Skills\Exceptions\SkillReadRefused;
use App\Deprecated\Skills\Models\SkillGeneration;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * A session's agent is asked to read skills its start handed it, and answered the keys asked; a skill it was not
 * handed is refused.
 */
#[TestsCommand(RequestSkillReadCommand::class)]
final class RequestSkillReadTest extends TestCase
{
    use RefreshHookDatabase;

    private const string HANDED = 'user-review-notes';

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner()->agent('Writer')->skill(self::HANDED, new SkillDraft(
            'Review notes',
            'Read before reviewing.',
            [new SectionDraft('notes', 'Notes', 'Read the diff first.')],
            '',
        ))->refreshSkills();
        $generation = SkillGeneration::query()->inState(GenerationStatus::Ready)->newestFirst()->firstOrFail();
        $this->journal->sessionOf('Writer')->handSkills($generation, [self::HANDED], []);
    }

    public function test_a_handed_skill_read_is_requested(): void
    {
        $session = $this->journal->sessionOf('Writer');

        $requested = $this->journal->asOwner(new RequestSkillReadCommand($session->id, [self::HANDED]))->get();

        $this->assertEquals(new RequestedSkillRead([self::HANDED]), $requested);
    }

    public function test_a_skill_the_session_was_not_handed_is_refused(): void
    {
        $session = $this->journal->sessionOf('Writer');
        $requestUnhanded = fn () => $this->journal->asOwner(new RequestSkillReadCommand($session->id, ['journal-plans']));

        $this->assertThrows($requestUnhanded, SkillReadRefused::class);
    }
}
