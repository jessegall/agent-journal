<?php

declare(strict_types=1);

namespace Tests\Engine\Bus;

use App\Engine\Bus\DeferredDisplays;
use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Sessions\Events\HookCalled;
use App\Engine\Shell\Listeners\RecordShellCall;
use App\Engine\States\Enums\HookType;
use App\Http\Middleware\AnswerBeforeDisplays;
use Domain\Chat\Listeners\MarkToolUse;
use Domain\Chat\Listeners\ShowStartedAgentStep;
use ReflectionClass;
use stdClass;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(DeferredDisplays::class)]
#[Tests(AnswerBeforeDisplays::class)]
final class DeferredDisplaysTest extends EngineTestCase
{
    public function test_display_listeners_of_a_request_that_answers_first_run_after_it_in_their_order(): void
    {
        $displays = $this->app->make(DeferredDisplays::class);
        $hookCall = new ReflectionClass(HookCalled::class)->newInstanceWithoutConstructor();
        $ran = [];

        $this->assertFalse($displays->isHeld(MarkToolUse::class, $hookCall));

        $displays->deferFromNow();

        $this->assertTrue($displays->isHeld(MarkToolUse::class, $hookCall));
        $this->assertFalse($displays->isHeld(MarkToolUse::class, new stdClass()));
        $this->assertFalse($displays->isHeld(RecordShellCall::class, $hookCall));

        $displays->hold(static function () use (&$ran): void {
            $ran[] = 'request';
        });

        $displays->hold(static function () use (&$ran): void {
            $ran[] = 'finish';
        });

        $this->assertSame([], $ran);

        $displays->runHeld();

        $this->assertSame(['request', 'finish'], $ran);
        $this->assertFalse($displays->isHeld(MarkToolUse::class, $hookCall));
    }

    public function test_of_several_events_only_the_last_shows_how_something_stands(): void
    {
        $displays = $this->app->make(DeferredDisplays::class);
        $ran = [];

        $show = static function (string $actorId, string $step) use (&$ran, $displays): void {
            $event = self::toolRequestOf($actorId);

            $displays->holdNewest(ShowStartedAgentStep::class, $event, static function () use (&$ran, $step): void {
                $ran[] = $step;
            });
        };

        $this->assertFalse($displays->isGathered(ShowStartedAgentStep::class));

        $displays->gatherFromNow();

        $this->assertTrue($displays->isGathered(ShowStartedAgentStep::class));
        $this->assertFalse($displays->isGathered(MarkToolUse::class));

        $show('ada', 'ada reads');

        $show('ben', 'ben builds');

        $show('ada', 'ada writes');

        $this->assertSame([], $ran);

        $displays->runHeld();

        $this->assertSame(['ben builds', 'ada writes'], $ran);
        $this->assertFalse($displays->isGathered(ShowStartedAgentStep::class));
    }

    /**
     * An agent that starts to use a tool.
     */
    private static function toolRequestOf(string $actorId): HookCalled
    {
        return new HookCalled(
            'run-1',
            $actorId,
            'inbox:1',
            HookType::ToolRequested->value,
            'hook-1',
            HookDecision::Neutral,
            wasStopped: false,
            changesContext: false,
        );
    }
}
