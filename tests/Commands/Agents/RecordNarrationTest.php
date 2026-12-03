<?php

declare(strict_types=1);

namespace Tests\Commands\Agents;

use App\Agents\Commands\RecordNarration\RecordNarrationCommand;
use App\Agents\Enums\ActivityType;
use App\Agents\Models\ActivityEntry;
use App\Messages\Models\Message;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

#[TestsCommand(RecordNarrationCommand::class)]
final class RecordNarrationTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_narration_belongs_to_the_agent_activity(): void
    {
        $this->journal->owner()->agent('Writer')->actAs('Writer');
        $this->journal->run(new RecordNarrationCommand('Reading the brief.'));

        $entry = ActivityEntry::query()->sole();
        $this->assertSame(ActivityType::Narrated, $entry->type);
        $this->assertSame($this->journal->agentCalled('Writer')->id, $entry->actor_id);
        $this->assertSame(0, Message::query()->count());
    }
}
