<?php

declare(strict_types=1);

namespace Tests\Commands\Profiles;

use App\Profiles\Commands\ApplyProfileProposal\ApplyProfileProposalCommand;
use App\Profiles\Models\ProfileRevision;
use App\Profiles\ProfileProposal;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * A checked proposal becomes the next revision of each profile in it, authored by the actor of the action.
 */
#[TestsCommand(ApplyProfileProposalCommand::class)]
final class ApplyProfileProposalTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_each_profile_gets_its_next_revision(): void
    {
        $this->journal->owner()->installProfiles();
        $proposal = ProfileProposal::fromConfiguration(config('journal.profiles'))->withBuiltIns();
        $revisions = ProfileRevision::query()->count();

        $this->journal->asOwner(new ApplyProfileProposalCommand($proposal));

        $this->assertSame($revisions + count($proposal->profiles), ProfileRevision::query()->count());
    }
}
