<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Routes;

use Carbon\CarbonImmutable;
use Domain\Chat\Http\Controllers\LeaveWaitingChatPageController;
use Domain\Chat\Support\WaitingChatPages;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(LeaveWaitingChatPageController::class)]
final class LeaveWaitingChatPageControllerTest extends EngineTestCase
{
    public function test_a_page_that_was_left_waits_no_more(): void
    {
        $user = $this->actor();
        $pages = $this->app->make(WaitingChatPages::class);

        $pages->add($user->actorId(), WaitingChatPages::NEW_PROJECT, CarbonImmutable::now()->addMinute());

        $this->actingAs($user)->post(route('waitingChatPage.leave'), ['project' => ''])->assertNoContent();

        $this->assertFalse($pages->has($user->actorId(), WaitingChatPages::NEW_PROJECT));
    }
}
