<?php

declare(strict_types=1);

namespace Tests\Deprecated\Support\Entries;

use Illuminate\Testing\TestResponse;
use Symfony\Component\HttpFoundation\Response;
use Tests\Deprecated\Support\Entries\RouteEntryTestCase;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\RouteCall;

/**
 * The entry test of a route only some callers reach: beside the reach test, the same call from the caller the route
 * refuses is turned away and sends on nothing, and so is a user the page is hidden from, when the arrangement names
 * one.
 */
abstract class GuardedRouteEntryTestCase extends RouteEntryTestCase
{
    public function test_a_caller_without_access_is_refused_and_nothing_is_dispatched(): void
    {
        $call = $this->arrangedCall();
        $this->journal->recordCommands()->recorderReplies($call->replies);

        $this->assertRefused($this->sendAsRefused($call));
        $this->journal->assertNothingDispatched();

        if ($call->hiddenFrom !== null) {
            $this->journal->actAs($call->hiddenFrom);
            $this->assertRefused($this->send($call, Caller::User));
            $this->journal->assertNothingDispatched();
        }
    }

    /**
     * The call as the route's refused caller: a guest for a user's route, an unsigned call for an agent's, and a
     * signed-in user for a guest's.
     *
     * @return TestResponse<Response>
     */
    private function sendAsRefused(RouteCall $call): TestResponse
    {
        $method = $this->entry()->method;
        $target = $this->targetOf($call);

        return match ($call->caller) {
            Caller::User => $this->sendAsGuest($call),
            Caller::Agent => $this->json(
                $method,
                $target,
                $call->payload,
            ),
            Caller::Guest => $this->sendAsOwner($call),
            Caller::Public => $this->fail('A public route has no refused caller: base its test on RouteEntryTestCase.'),
        };
    }

    /**
     * @return TestResponse<Response>
     */
    private function sendAsGuest(RouteCall $call): TestResponse
    {
        $this->journal->asGuest();

        return $this->send($call, Caller::Guest);
    }

    /**
     * @return TestResponse<Response>
     */
    private function sendAsOwner(RouteCall $call): TestResponse
    {
        $this->journal->owner();

        return $this->send($call, Caller::User);
    }

    /**
     * A refusal: a 4xx answer, or a redirect away from the route, as a guest sent to sign in gets.
     *
     * @param  TestResponse<Response>  $response
     */
    private function assertRefused(TestResponse $response): void
    {
        $this->assertTrue(
            $response->isRedirect() || $response->isClientError(),
            "{$this->entry()->entryName()} let the refused caller in: {$response->getStatusCode()}.",
        );
    }
}
