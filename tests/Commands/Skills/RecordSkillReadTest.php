<?php

declare(strict_types=1);

namespace Tests\Commands\Skills;

use App\Skills\Commands\RecordSkillRead\RecordSkillReadCommand;
use App\Skills\Dtos\SectionDraft;
use App\Skills\Dtos\SkillDraft;
use App\Skills\Enums\ReadEvidence;
use App\Skills\Models\SkillGeneration;
use App\Skills\Models\SkillReadEntry;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * A read of a skill the session was handed is recorded; a read of one it was not handed is not.
 */
#[TestsCommand(RecordSkillReadCommand::class)]
final class RecordSkillReadTest extends TestCase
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
        $generation = SkillGeneration::findLatestReady();
        $this->assertNotNull($generation);
        $this->journal->sessionOf('Writer')->handSkills($generation, [self::HANDED], []);
    }

    public function test_a_read_of_a_handed_skill_is_recorded(): void
    {
        $session = $this->journal->sessionOf('Writer');

        $isRecorded = $this->journal->asOwner(
            new RecordSkillReadCommand($session->id, self::HANDED, ReadEvidence::FullFileRead, null),
        );

        $this->assertTrue($isRecorded);
        $this->assertSame([self::HANDED], $this->readKeysOf($session->id));
    }

    public function test_a_read_of_a_skill_the_session_was_not_handed_is_not_recorded(): void
    {
        $session = $this->journal->sessionOf('Writer');

        $isRecorded = $this->journal->asOwner(
            new RecordSkillReadCommand($session->id, 'journal-plans', ReadEvidence::FullFileRead, null),
        );

        $this->assertFalse($isRecorded);
        $this->assertSame([], $this->readKeysOf($session->id));
    }

    /**
     * @return list<string>
     */
    private function readKeysOf(string $sessionId): array
    {
        return array_map(
            fn (SkillReadEntry $entry) => $entry->skill_key,
            SkillReadEntry::findLatestOfSession($sessionId, 10),
        );
    }
}
