<?php

declare(strict_types=1);

namespace Tests\Commands\Skills;

use App\Resolvers\Skills\Scopes\ReadyGenerationScope;
use App\Resolvers\Skills\SkillGenerationResolver;
use App\Skills\Commands\RequestSkillRead\RequestSkillReadCommand;
use App\Skills\Data\RequestedSkillReads;
use App\Skills\Dtos\SectionDraft;
use App\Skills\Dtos\SkillDraft;
use App\Skills\Exceptions\SkillReadRefused;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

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
        $generation = SkillGenerationResolver::withScope(new ReadyGenerationScope())->one()->resolve();
        $this->assertNotNull($generation);
        $this->journal->sessionOf('Writer')->handSkills($generation, [self::HANDED], []);
    }

    public function test_a_handed_skill_read_is_requested(): void
    {
        $session = $this->journal->sessionOf('Writer');

        $requested = $this->journal->asOwner(new RequestSkillReadCommand($session->id, [self::HANDED]))->get();

        $this->assertEquals(new RequestedSkillReads([self::HANDED]), $requested);
    }

    public function test_a_skill_the_session_was_not_handed_is_refused(): void
    {
        $session = $this->journal->sessionOf('Writer');
        $requestUnhanded = fn () => $this->journal->asOwner(new RequestSkillReadCommand($session->id, ['journal-plans']));

        $this->assertThrows($requestUnhanded, SkillReadRefused::class);
    }
}
