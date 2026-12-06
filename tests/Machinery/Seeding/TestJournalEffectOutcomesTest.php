<?php

declare(strict_types=1);

namespace Tests\Machinery\Seeding;

use App\Bus\Enums\EffectOutcome;
use App\Bus\Contracts\OuterTransactionOwner;
use App\Sessions\SessionDriverLock;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\Support\RefreshHookDatabase;
use Tests\Support\Seeding\TestJournal;
use Tests\TestCase;

#[TestsMachinery(TestJournal::class)]
final class TestJournalEffectOutcomesTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_the_session_lock_is_available_inside_the_fixture_scope(): void
    {
        $session = $this->journal->owner()->agent('Writer')->sessionOf('Writer');
        $locks = $this->app->make(SessionDriverLock::class);

        $this->journal->withSessionDriverLock($session, fn () => $locks->assertHeld($session->id));

        $this->assertSame($this->journal, $this->journal->withSessionDriverLock($session, static fn () => null));
    }

    public function test_the_logical_outcome_only_applies_inside_the_fixture_scope(): void
    {
        $owner = $this->app->make(OuterTransactionOwner::class);
        $this->journal->withEffectOutcome(
            EffectOutcome::Unknown,
            fn () => $this->assertSame(EffectOutcome::Unknown, $owner->effectOutcome()),
        );

        $this->assertNull($owner->effectOutcome());
    }
}
