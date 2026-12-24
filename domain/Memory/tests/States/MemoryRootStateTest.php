<?php

declare(strict_types=1);

namespace Domain\Memory\Tests\States;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Options\None;
use App\Engine\Options\Some;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use App\Engine\States\Models\ActorFrame;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Memory\Commands\CreateMemory\CreateMemoryCommand;
use Domain\Memory\Data\CreateMemoryData;
use Domain\Memory\Enums\MemoryStatus;
use Domain\Memory\Models\Memory;
use Domain\Memory\Overview\MemoryOverviewSection;
use Domain\Memory\Resources\MemoryResource;
use Domain\Memory\States\MemoryRootState;
use Tests\Support\Attributes\StateTest;
use Tests\Support\EngineTestCase;

#[StateTest(MemoryRootState::class)]
final class MemoryRootStateTest extends EngineTestCase
{
    use SeedsAccounts;

    public function test_the_overview_shows_the_heaviest_memories_first_and_stops_at_the_limit(): void
    {
        $agent = $this->agent();
        $light = $this->remember($agent, 'Light one.', 2);
        $heavy = $this->remember($agent, 'Heavy one.', 8);

        $this->remember($agent, 'Lightest one.', 1);

        $this->dispatch(new UpdateSettingCommand(MemoryRootState::OVERVIEW_MEMORY_LIMIT, 2));

        [$list] = $this->app->make(MemoryOverviewSection::class)->linesFor($agent);

        $this->assertSame([self::lineOf($heavy), self::lineOf($light)], $list->lines);
        $this->assertStringContainsString('left out: 1.', $list->text());
    }

    public function test_every_permanent_memory_stands_in_the_overview_whatever_the_limit(): void
    {
        $agent = $this->agent();

        $this->remember($agent, 'Light one.', 2);

        foreach (['First.', 'Second.'] as $text) {
            $data = CreateMemoryData::new($text, weight: 5, status: MemoryStatus::Permanent);

            $this->asActor($agent, fn (): MemoryResource => $this->dispatch(new CreateMemoryCommand($data)));
        }

        $this->dispatch(new UpdateSettingCommand(MemoryRootState::OVERVIEW_MEMORY_LIMIT, 1));

        [$first, $second, $fading] = $this->app->make(MemoryOverviewSection::class)->linesFor($agent);

        $this->assertStringEndsWith('First.', $first);
        $this->assertStringEndsWith('Second.', $second);
        $this->assertSame([[], 1], [$fading->lines, $fading->leftOutCount]);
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
     * @return Actor
     */
    private function agent(): Actor
    {
        $this->actor();

        return $this->agentActor();
    }

    /**
     * @param  Actor  $agent
     * @param  string  $text
     * @param  int  $weight
     * @return MemoryResource
     */
    private function remember(Actor $agent, string $text, int $weight): MemoryResource
    {
        return $this->asActor(
            $agent,
            fn () => $this->dispatch(new CreateMemoryCommand(CreateMemoryData::new(text: $text, weight: $weight))),
        );
    }

    /**
     * @param  Actor  $agent
     * @param  string  $event
     * @param  array<string, mixed>  $payload
     * @return HookResponse
     */
    private function hook(Actor $agent, string $event, array $payload = []): HookResponse
    {
        $call = new HookCall(
            $event,
            $payload,
            ToolType::Shell,
            toolName: new Some('Bash'),
            shellCall: None::create(),
            toolSummary: None::create(),
        );

        return $this->dispatch(new ListenHookCommand($agent->actorId(), $call));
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
