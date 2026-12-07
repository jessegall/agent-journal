<?php

declare(strict_types=1);

namespace Tests\Commands\Skills;

use App\Resolvers\Agents\AgentSessionResolver;
use App\Resolvers\Skills\Scopes\ReadyGenerationScope;
use App\Resolvers\Skills\SkillGenerationResolver;
use App\Skills\Commands\RecordSkillRead\RecordSkillReadCommand;
use App\Skills\Dtos\SectionDraft;
use App\Skills\Dtos\SkillDraft;
use App\Skills\Enums\ReadEvidence;
use App\Skills\Models\SkillReadEntry;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\Support\Skills\NewestSessionReadsScope;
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
        $generation = SkillGenerationResolver::withScope(new ReadyGenerationScope())->one()->resolve();
        $this->journal->sessionOf('Writer')->handSkills($generation, [self::HANDED], []);
    }

    public function test_a_read_of_a_handed_skill_is_recorded(): void
    {
        $session = $this->journal->sessionOf('Writer');

        $isRecorded = $this->journal->asOwner(
            new RecordSkillReadCommand(
                $session->id,
                skillKey: self::HANDED,
                evidence: ReadEvidence::FullFileRead,
                address: null,
            ),
        )->get();

        $this->assertTrue($isRecorded);
        $this->assertSame([self::HANDED], $this->readKeysOf($session->id));
    }

    public function test_a_read_of_a_skill_the_session_was_not_handed_is_not_recorded(): void
    {
        $session = $this->journal->sessionOf('Writer');

        $isRecorded = $this->journal->asOwner(
            new RecordSkillReadCommand(
                $session->id,
                skillKey: 'journal-plans',
                evidence: ReadEvidence::FullFileRead,
                address: null,
            ),
        )->get();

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
            array_values(
                AgentSessionResolver::one($sessionId)->resolve()->skillReadEntries()->tap(new NewestSessionReadsScope($sessionId, 10))->get()->all(),
            ),
        );
    }
}
