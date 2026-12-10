<?php

declare(strict_types=1);

namespace Tests\Deprecated\Machinery\Seeding;

use App\Deprecated\Actors\Contracts\CurrentActor;
use Tests\Deprecated\Support\Entries\Attributes\TestsMachinery;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\Support\Seeding\Exceptions\FixtureRefused;
use Tests\Deprecated\Support\Seeding\TestJournal;
use Tests\Deprecated\TestCase;

/**
 * The journal acts as one actor at a time, a switch to an actor it cannot find leaves the actor before in place, and
 * an agent's console commands reach the journal signed by its start.
 */
#[TestsMachinery(TestJournal::class)]
final class TestJournalRequestsTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_an_unknown_actor_leaves_the_actor_unchanged(): void
    {
        $this->journal->owner()->agent('Ada')->actAs('Ada');

        $this->assertThrows(fn () => $this->journal->actAs('Nobody'), FixtureRefused::class);

        $expected = $this->journal->actorCalled('Ada');
        $actual = $this->app->make(CurrentActor::class)->actor();
        $this->assertEquals(
            $expected,
            $actual,
        );
    }

    public function test_switching_from_an_agent_to_the_owner_signs_the_owner_in(): void
    {
        $this->journal->owner()->agent('Ada')->actAs('Ada')->actAs('Owner');

        $this->assertSame($this->journal->ownerUser()->id, $this->app->make('auth')->guard()->id());
        $expected = $this->journal->actorCalled('Owner');
        $actual = $this->app->make(CurrentActor::class)->actor();
        $this->assertEquals(
            $expected,
            $actual,
        );
    }
}
