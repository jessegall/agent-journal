<?php

declare(strict_types=1);

namespace Tests\Deprecated\Machinery\Skills;

use App\Deprecated\Resolvers\Agents\AgentResolver;
use App\Deprecated\Skills\Enums\ReadEvidence;
use App\Deprecated\Skills\Events\SkillRead;
use App\Deprecated\Skills\Models\SkillReadEntry;
use Tests\Deprecated\Support\Entries\Attributes\TestsMachinery;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\Support\Skills\NewestSessionViewsScope;
use Tests\Deprecated\TestCase;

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

        $entry = $session->createSkillReadEntry('journal', ReadEvidence::FullFileRead, null);

        $stored = $session->getSkillReadEntry($entry->id);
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

        $session->createSkillReadEntry('journal', ReadEvidence::FullFileRead, null);
        $second = $session->createSkillReadEntry('journal', ReadEvidence::ClaudeSkillTool, null);

        $sessionReads = new NewestSessionViewsScope($session->id, 10);
        $entries = array_values($session->skillReadEntries()->tap($sessionReads)->get()->all());
        $this->assertCount(2, $entries);
        $this->assertSame($second->id, $entries[0]->id);
    }

    public function test_forgetting_an_agents_reads_deletes_only_its_records(): void
    {
        $this->journal->owner()->agent('Writer')->agent('Reader');
        $writer = $this->journal->sessionOf('Writer');
        $reader = $this->journal->sessionOf('Reader');
        $writer->createSkillReadEntry('journal', ReadEvidence::FullFileRead, null);
        $writer->createSkillReadEntry('journal-plans', ReadEvidence::FullFileRead, null);
        $reader->createSkillReadEntry('journal', ReadEvidence::FullFileRead, null);

        $agentId = $writer->agent_id;
        $agent = AgentResolver::one($agentId)->resolve();

        foreach ($agent->skillReads as $entry) {
            $agent->deleteSkillReadEntry($entry->id);
        }

        $writerReads = new NewestSessionViewsScope($writer->id, 10);
        $this->assertSame([], array_values($writer->skillReadEntries()->tap($writerReads)->get()->all()));
        $readerReads = new NewestSessionViewsScope($reader->id, 10);
        $this->assertCount(1, array_values($reader->skillReadEntries()->tap($readerReads)->get()->all()));
    }
}
