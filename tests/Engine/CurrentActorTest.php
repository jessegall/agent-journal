<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Actors\CurrentActor;
use App\Engine\Actors\Exceptions\ActorRefused;
use App\Engine\Actors\JournalActor;
use Illuminate\Log\Context\Repository;
use RuntimeException;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(CurrentActor::class)]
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

    public function test_the_journal_acts_through_its_own_method_and_never_by_its_id(): void
    {
        $user = $this->actor();
        $journal = $this->app->make(ActorResolver::class)->actorOf(JournalActor::ID);

        $this->assertThrows(fn () => $this->current()->actAs($journal), ActorRefused::class);
        $this->assertThrows(
            fn () => $this->current()->actingAs(JournalActor::ID, static fn () => null),
            ActorRefused::class,
        );

        $this->assertSame($user->actorId(), $this->current()->actor()->actorId());

        $during = $this->current()->actingAsJournal(fn () => $this->current()->actor()->actorId());

        $this->assertSame(JournalActor::ID, $during);
        $this->assertSame($user->actorId(), $this->current()->actor()->actorId());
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
