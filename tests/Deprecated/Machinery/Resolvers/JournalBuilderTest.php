<?php

declare(strict_types=1);

namespace Tests\Deprecated\Machinery\Resolvers;

use App\Agents\Models\Agent;
use App\Deprecated\Models\Support\JournalBuilder;
use App\Deprecated\Resolvers\Agents\AgentResolver;
use App\Deprecated\Support\Resolver\Enums\ReadLock;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Deprecated\Support\Entries\Attributes\TestsMachinery;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * A record read under a lock reads what belongs to it under that lock too: a read through its relationship locks, one
 * through the relationship of a record read without a lock does not, and a record claimed by skipping held ones reads
 * its relationships for update.
 */
#[TestsMachinery(JournalBuilder::class)]
final class JournalBuilderTest extends TestCase
{
    use RefreshHookDatabase;

    private string $agentId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner()->agent('Main');
        $this->agentId = $this->journal->agentCalled('Main')->id;
    }

    public function test_a_read_through_a_relationship_of_a_locked_record_locks(): void
    {
        $agent = AgentResolver::one($this->agentId)->locked()->resolve();

        $this->assertStringEndsWith(ReadLock::Update->value, $this->restartReadOf($agent));
    }

    public function test_a_read_through_a_relationship_of_an_unlocked_record_locks_nothing(): void
    {
        $agent = AgentResolver::one($this->agentId)->resolve();

        $this->assertStringNotContainsString(ReadLock::Update->value, $this->restartReadOf($agent));
    }

    public function test_a_record_claimed_by_skipping_held_ones_reads_its_relationships_for_update(): void
    {
        $agent = AgentResolver::one($this->agentId)->resolve();
        $agent->rememberReadLock(ReadLock::SkipLocked);

        $this->assertStringEndsWith(ReadLock::Update->value, $this->restartReadOf($agent));
    }

    /**
     * The statement that reads one restart through the agent's relationship.
     */
    private function restartReadOf(Agent $agent): string
    {
        $restartId = (string) Str::ulid();
        DB::flushQueryLog();
        DB::enableQueryLog();

        $agent->restarts()->find($restartId);

        return array_column(DB::getQueryLog(), 'query')[0];
    }
}
