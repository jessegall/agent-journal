<?php

declare(strict_types=1);

namespace Tests\Engine\Bus;

use App\Engine\Bus\DeferredDisplays;
use App\Engine\Sessions\Events\HookCalled;
use App\Engine\Shell\Listeners\RecordShellCall;
use App\Http\Middleware\AnswerBeforeDisplays;
use Domain\Chat\Listeners\MarkToolUse;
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
}
