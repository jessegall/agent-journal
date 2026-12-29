<?php

declare(strict_types=1);

namespace Tests\Engine\States;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\HookCall;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use App\Engine\States\Commands\ListenHooks\ListenHooksCommand;
use App\Engine\States\Data\ToolCardData;
use App\Engine\States\Enums\HookType;
use App\Engine\States\Models\ToolCard;
use App\Engine\States\QuietWalk;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;
use Tests\Engine\TestDomainTestCase;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;

#[TestSubject(QuietWalk::class)]
final class QuietWalkTest extends TestDomainTestCase
{
    public function test_hooks_that_change_nothing_write_nothing(): void
    {
        $actor = $this->actorWithCard();
        $calls = array_fill(0, 30, HookCall::ofHookType(HookType::ToolFinished));
        $queries = [];

        DB::listen(static function (QueryExecuted $query) use (&$queries): void {
            $queries[] = $query->sql;
        });

        $responses = $this->dispatch(new ListenHooksCommand($actor->actorId(), $calls));

        $this->assertCount(30, $responses);
        $this->assertSame([], preg_grep('/advisory|for (no key )?update|^(insert|update|delete)/i', $queries));
        $this->assertCount(1, preg_grep('/tool_cards/', $queries));
    }

    public function test_a_card_that_no_longer_holds_is_written_again_also_when_nothing_changed(): void
    {
        $actor = $this->actorWithCard();
        $calls = [HookCall::ofHookType(HookType::ToolFinished)];

        ToolCard::markStale();

        $this->dispatch(new ListenHooksCommand($actor->actorId(), $calls));

        $this->assertFalse(ToolCard::query()->forActor($actor)->where('is_stale', true)->exists());
    }

    #[WritesRecords('A card as a version before wrote it, which JSON of today cannot read.')]
    public function test_a_hook_of_an_agent_with_a_card_of_another_form_goes_through_and_leaves_a_new_card(): void
    {
        $actor = $this->actorWithCard();

        DB::table('tool_cards')->where('actor_id', $actor->actorId())->update(['card' => '{}', 'form' => null]);

        $calls = [HookCall::ofHookType(HookType::ToolFinished)];
        $responses = $this->dispatch(new ListenHooksCommand($actor->actorId(), $calls));

        $this->assertCount(1, $responses);
        $this->assertSame(1, ToolCard::query()->forActor($actor)->notStale()->count());
    }

    /**
     * An actor with its root states and the answers prepared for the run it has open.
     */
    #[WritesRecords('A card without a rule in it.')]
    private function actorWithCard(): Actor
    {
        $actor = $this->actor();

        $this->dispatch(new ListenHookCommand($actor->actorId(), HookCall::ofHookType(HookType::SessionStarted)));

        $token = DriverRun::hashOf('a-token');
        $run = $this->dispatch(new CreateDriverRunCommand($actor->actorId(), 'chat', $token, StreamJsonDriver::class));

        ToolCard::query()->forActor($actor)->delete();
        ToolCard::create($actor, new ToolCardData($run->id, []));

        return $actor;
    }
}
