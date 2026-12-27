<?php

declare(strict_types=1);

namespace Domain\Memory\Tests\States;

use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\States\Models\ActorFrame;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Memory\Commands\CreateMemory\CreateMemoryCommand;
use Domain\Memory\Data\CreateMemoryData;
use Domain\Memory\Enums\MemoryStatus;
use Domain\Memory\Models\Memory;
use Domain\Memory\Overview\MemoryOverviewSection;
use Domain\Memory\Resources\MemoryResource;
use Domain\Memory\States\MemoryRootState;
use Domain\Memory\Tests\Support\SeedsMemories;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject(MemoryRootState::class)]
final class MemoryRootStateTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsMemories;

    public function test_the_overview_shows_every_memory_the_permanent_ones_first_and_then_the_heaviest(): void
    {
        $agent = $this->agent();
        $light = $this->remember($agent, 'Light one.', 2);
        $heavy = $this->remember($agent, 'Heavy one.', 8);
        $permanent = CreateMemoryData::new('Permanent one.', weight: 1, status: MemoryStatus::Permanent);

        $this->asActor($agent, fn (): MemoryResource => $this->dispatch(new CreateMemoryCommand($permanent)));

        $lines = $this->app->make(MemoryOverviewSection::class)->linesFor($agent);

        $this->assertStringEndsWith('Permanent one.', $lines[0]);
        $this->assertSame([self::lineOf($heavy), self::lineOf($light)], array_slice($lines, 1));
    }

    public function test_only_a_session_start_after_a_compaction_fades_the_memories(): void
    {
        $agent = $this->agent();
        $kept = $this->remember($agent, 'Keep the diff small.', 3);
        $gone = $this->remember($agent, 'An old detail.', 0);

        $this->hook($agent, 'SessionStart');

        $this->assertSame(3, Memory::query()->findOrFail($kept->id)->asResource()->weight);

        $this->hook($agent, 'SessionStart', ['source' => 'compact']);

        $this->assertSame(2, Memory::query()->findOrFail($kept->id)->asResource()->weight);
        $this->assertSame(MemoryStatus::Faded, Memory::query()->findOrFail($gone->id)->asResource()->status);
    }

    #[WritesRecords('a stack saved before the split of its root state')]
    public function test_a_stack_saved_before_the_split_holds_the_stop_for_a_due_weighing_as_before(): void
    {
        $agent = $this->agent();

        $this->remember($agent, 'Keep the diff small.', 5);

        ActorFrame::query()->forActor($agent->actorId())->forTypes(['memory.work', 'memory.marks'])->delete();

        ActorFrame::query()->forActor($agent->actorId())->forTypes(['memory.root'])->update(['data' => json_encode([
            'toolUses' => 0,
            'wasStopRefused' => false,
            'highestPercentPassed' => 55,
            'isWeighingDue' => true,
            'weighedIds' => [],
        ])]);

        $migration = require base_path('domain/Memory/database/migrations/2026_12_24_110000_split_memory_frames.php');

        $migration->up();

        $held = $this->hook($agent, 'Stop');

        $this->assertSame(HookDecision::Deny, $held->decision);
        $this->assertStringStartsWith(__('memory.prompts.weigh_before_stop'), $held->reason->get());
    }

    /**
     * The line an agent reads of the memory.
     */
    private static function lineOf(MemoryResource $memory): string
    {
        return __('memory.overview.memory', [
            'number' => $memory->number,
            'id' => $memory->id,
            'weight' => $memory->weight,
            'memory' => $memory->text,
        ]);
    }
}
