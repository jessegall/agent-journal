<?php

declare(strict_types=1);

namespace Tests\Deprecated\Machinery\Skills;

use App\Agents\Events\ContextStarted;
use App\Agents\Models\AgentSession;
use App\Deprecated\Drivers\Hooks\Enums\ContextStartType;
use App\Deprecated\Skills\Enums\ReadEvidence;
use App\Deprecated\Skills\Listeners\ClearAgentSkillRead;
use App\Deprecated\States\Data\StackTarget;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Deprecated\Support\Entries\Attributes\TestsMachinery;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\Support\Skills\NewestSessionViewsScope;
use Tests\Deprecated\TestCase;

/**
 * A session start leaves its agent with no skill read on record, a clear or a compaction keeps them, and another
 * agent's reads stay.
 */
#[TestsMachinery(ClearAgentSkillRead::class)]
final class ClearAgentSkillReadTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_a_start_leaves_the_agent_no_reads_and_another_agent_alone(): void
    {
        $this->journal->owner()->agent('Writer')->agent('Reader');
        $writer = $this->journal->sessionOf('Writer');
        $reader = $this->journal->sessionOf('Reader');
        $writer->createSkillReadEntry('journal', ReadEvidence::FullFileRead, null);
        $reader->createSkillReadEntry('journal', ReadEvidence::FullFileRead, null);

        $this->boundary($writer, ContextStartType::Start);

        $writerReads = new NewestSessionViewsScope($writer->id, 10);
        $this->assertSame([], array_values($writer->skillReadEntries()->tap($writerReads)->get()->all()));
        $readerReads = new NewestSessionViewsScope($reader->id, 10);
        $this->assertCount(1, array_values($reader->skillReadEntries()->tap($readerReads)->get()->all()));
    }

    /**
     * @return iterable<string, array{ContextStartType}>
     */
    public static function boundariesThatKeepReads(): iterable
    {
        yield 'a clear' => [ContextStartType::Clear];
        yield 'a compaction' => [ContextStartType::Compact];
        yield 'a resume' => [ContextStartType::Resume];
    }

    #[DataProvider('boundariesThatKeepReads')]
    public function test_the_other_boundaries_keep_the_reads(ContextStartType $type): void
    {
        $this->journal->owner()->agent('Writer');
        $session = $this->journal->sessionOf('Writer');
        $session->createSkillReadEntry('journal', ReadEvidence::FullFileRead, null);

        $this->boundary($session, $type);

        $sessionReads = new NewestSessionViewsScope($session->id, 10);
        $this->assertCount(1, array_values($session->skillReadEntries()->tap($sessionReads)->get()->all()));
    }

    private function boundary(AgentSession $session, ContextStartType $type): void
    {
        $this->app->make(ClearAgentSkillRead::class)->handle(new ContextStarted(
            new StackTarget($session->agent_id, $session->id),
            'hook-'.bin2hex(random_bytes(4)),
            $type,
        ));
    }
}
