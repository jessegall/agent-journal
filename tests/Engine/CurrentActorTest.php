<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Engine\Actors\CurrentActor;
use App\Engine\Testing\Attributes\EngineTest;
use App\Engine\Testing\EngineTestCase;
use Illuminate\Log\Context\Repository;
use RuntimeException;

#[EngineTest(CurrentActor::class)]
final class CurrentActorTest extends EngineTestCase
{
    public function test_another_actor_acts_for_the_length_of_the_work_only(): void
    {
        $user = $this->actor();
        $agent = $this->newActor();

        $during = $this->current()->actingAs($agent->actorId(), fn () => $this->current()->actor()->actorId());

        $this->assertSame($agent->actorId(), $during);
        $this->assertSame($user->actorId(), $this->current()->actor()->actorId());
    }

    public function test_nobody_acts_again_after_work_that_fails(): void
    {
        $agent = $this->newActor();

        $this->assertThrows(
            fn () => $this->current()->actingAs($agent->actorId(), fn () => throw new RuntimeException('The work failed.')),
            RuntimeException::class,
        );

        $this->assertTrue($this->current()->acting()->isEmpty());
    }

    public function test_a_queued_job_acts_as_whoever_queued_it(): void
    {
        $requester = $this->actor();
        $context = $this->app->make(Repository::class);
        $queued = $context->dehydrate();

        $this->actor();

        $context->hydrate($queued);

        $this->assertSame($requester->actorId(), $this->current()->actor()->actorId());
    }
}
