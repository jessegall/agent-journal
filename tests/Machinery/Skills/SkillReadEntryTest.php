<?php

declare(strict_types=1);

namespace Tests\Machinery\Skills;

use App\Skills\Enums\ReadEvidence;
use App\Skills\Events\SkillRead;
use App\Skills\Models\SkillReadEntry;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * Every proven read is a row that raises one fact; a second read is a second row; forgetting one agent's reads leaves
 * the others' and raises nothing.
 */
#[TestsMachinery(SkillReadEntry::class)]
final class SkillReadEntryTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_a_read_writes_a_record_with_the_agent_and_session_and_raises_one_fact(): void
    {
        $this->journal->owner()->agent('Writer');
        $session = $this->journal->sessionOf('Writer');

        $entry = SkillReadEntry::create($session, 'journal', ReadEvidence::FullFileRead, null);

        $stored = SkillReadEntry::query()->whereKey($entry->id)->sole();
        $this->assertSame($session->agent_id, $stored->agent_id);
        $this->assertSame($session->id, $stored->session_id);
        $this->assertSame('journal', $stored->skill_key);
        $this->assertSame(ReadEvidence::FullFileRead, $stored->evidence);

        $raised = $entry->takeRaisedEvents();
        $this->assertCount(1, $raised);
        $this->assertInstanceOf(SkillRead::class, $raised[0]);
        $this->assertSame([$session->id, 'journal'], [$raised[0]->sessionId, $raised[0]->skillKey]);
    }

    public function test_a_second_read_is_a_second_record_and_the_newest_comes_first(): void
    {
        $this->journal->owner()->agent('Writer');
        $session = $this->journal->sessionOf('Writer');

        SkillReadEntry::create($session, 'journal', ReadEvidence::FullFileRead, null);
        $second = SkillReadEntry::create($session, 'journal', ReadEvidence::ClaudeSkillTool, null);

        $entries = SkillReadEntry::findLatestOfSession($session->id, 10);
        $this->assertCount(2, $entries);
        $this->assertSame($second->id, $entries[0]->id);
    }

    public function test_forgetting_an_agents_reads_deletes_only_its_records(): void
    {
        $this->journal->owner()->agent('Writer')->agent('Reader');
        $writer = $this->journal->sessionOf('Writer');
        $reader = $this->journal->sessionOf('Reader');
        SkillReadEntry::create($writer, 'journal', ReadEvidence::FullFileRead, null);
        SkillReadEntry::create($writer, 'journal-plans', ReadEvidence::FullFileRead, null);
        SkillReadEntry::create($reader, 'journal', ReadEvidence::FullFileRead, null);

        foreach (SkillReadEntry::findBatchOfAgent($writer->agent_id) as $entry) {
            $entry->forget();
        }

        $this->assertSame([], SkillReadEntry::findLatestOfSession($writer->id, 10));
        $this->assertCount(1, SkillReadEntry::findLatestOfSession($reader->id, 10));
    }
}
