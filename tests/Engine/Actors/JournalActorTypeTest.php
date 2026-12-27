<?php

declare(strict_types=1);

namespace Tests\Engine\Actors;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Actors\JournalActor;
use App\Engine\Actors\JournalActorType;
use App\Engine\Actors\UserActorType;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(JournalActorType::class)]
final class JournalActorTypeTest extends EngineTestCase
{
    public function test_every_installation_has_the_journal_as_an_actor_that_is_no_user(): void
    {
        $journal = $this->app->make(ActorResolver::class)->actorOf(JournalActor::ID);
        $journalType = $this->app->make(JournalActorType::class);
        $userType = $this->app->make(UserActorType::class);

        $this->assertSame('Journal', $journal->name());
        $this->assertTrue($journalType->includes($journal));
        $this->assertFalse($userType->includes($journal));
        $this->assertFalse($journalType->includes($this->newActor()));
    }
}
