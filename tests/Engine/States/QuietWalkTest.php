<?php

declare(strict_types=1);

namespace Tests\Engine\States;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\HookCall;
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
    }

    public function test_a_card_that_no_longer_holds_is_written_again_also_when_nothing_changed(): void
    {
        $actor = $this->actorWithCard();
        $calls = [HookCall::ofHookType(HookType::ToolFinished)];

        ToolCard::markStale();

        $this->dispatch(new ListenHooksCommand($actor->actorId(), $calls));

        $this->assertFalse(ToolCard::query()->forActor($actor)->where('is_stale', true)->exists());
    }

    /**
     * An actor with its root states and the answers prepared for a run.
     */
    #[WritesRecords('A card of a run, without a driver that opens one.')]
    private function actorWithCard(): Actor
    {
        $actor = $this->actor();

        $this->dispatch(new ListenHookCommand($actor->actorId(), HookCall::ofHookType(HookType::SessionStarted)));

        ToolCard::create($actor, new ToolCardData('run-1', []));

        return $actor;
    }
}
