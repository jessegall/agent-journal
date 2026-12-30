<?php

declare(strict_types=1);

namespace Tests\Engine\States;

use App\Engine\Drivers\HookCall;
use App\Engine\States\Commands\KeepGivenText\KeepGivenTextCommand;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use App\Engine\States\Enums\HookType;
use App\Engine\States\GivenTextState;
use App\Engine\States\Models\ActorFrame;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(GivenTextState::class)]
final class GivenTextStateTest extends EngineTestCase
{
    #[TestWith([HookType::NativeStopped])]
    #[TestWith([HookType::SessionStarted])]
    public function test_it_leaves_the_stack_when_what_was_given_is_no_longer_held(HookType $hook): void
    {
        $actorId = $this->actor()->actorId();

        $this->dispatch(new KeepGivenTextCommand($actorId, 'record:1', 'first'));
        $this->dispatch(new ListenHookCommand($actorId, HookCall::ofHookType($hook)));

        $this->assertSame(0, ActorFrame::query()->forTypes(['engine.given_text'])->count());
    }
}
