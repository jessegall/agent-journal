<?php

declare(strict_types=1);

namespace Domain\Sequences\Tests\Routes;

use Domain\Sequences\Http\Pages\Sequences\SequencesPage;
use Domain\Sequences\SequencesDomain;
use Inertia\Testing\AssertableInertia;
use Tests\Support\DomainBoot;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

/**
 * The owner opens the form for a new sequence.
 */
#[TestsRoute('GET', 'sequences.new')]
final class SequencesControllerNewGetTest extends GuardedRouteEntryTestCase
{
    public function test_a_new_sequence_editor_starts_from_the_drafted_fields(): void
    {
        $journal = $this->journal->owner()->installProfiles();

        $this->actingAs($journal->ownerUser())->get(route('sequences.new', [
            'name' => 'Release',
            'steps' => "Build\nShip",
        ]))
            ->assertInertia(fn (AssertableInertia $page) => $page->component(SequencesPage::COMPONENT)
                ->where('editor.method', 'POST')
                ->where('editor.name', 'Release')
                ->where('editor.steps.1.title', 'Ship')
                ->etc());
    }

    protected static function bootedDomains(): array
    {
        return \Tests\Support\DomainBoot::withRequirements(\Domain\Profiles\ProfilesDomain::class, ...DomainBoot::withRequirements(SequencesDomain::class));
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->installProfiles();

        return RouteCall::as(Caller::User);
    }
}
