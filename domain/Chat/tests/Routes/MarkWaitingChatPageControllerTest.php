<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Routes;

use Domain\Chat\Http\Controllers\MarkWaitingChatPageController;
use Domain\Chat\Support\WaitingChatPages;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(MarkWaitingChatPageController::class)]
final class MarkWaitingChatPageControllerTest extends EngineTestCase
{
    public function test_the_viewers_page_waits_until_its_command_ends(): void
    {
        $user = $this->actor();
        $pages = $this->app->make(WaitingChatPages::class);
        $until = now()->addMinutes(2)->toIso8601String();

        $this->actingAs($user)->post(route('waitingChatPage.mark'), ['until' => $until])->assertNoContent();

        $this->assertTrue($pages->has($user->actorId(), WaitingChatPages::NEW_PROJECT));

        $this->travel(3)->minutes();

        $this->assertFalse($pages->has($user->actorId(), WaitingChatPages::NEW_PROJECT));
    }
}
