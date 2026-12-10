<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Machinery;

use Domain\Profiles\Console\Commands\ProfileActivateCommand;
use Domain\Profiles\Models\Profile;
use Domain\Profiles\Models\ProfileRevision;
use Domain\Profiles\Tests\TestCase;
use Tests\Deprecated\Support\Entries\Attributes\TestsMachinery;
use Tests\Deprecated\Support\RefreshHookDatabase;

/**
 * Every update activates the profiles: before the owner signs up the journal installs the built-ins itself, and a
 * run that finds them unchanged adds no revision.
 */
#[TestsMachinery(ProfileActivateCommand::class)]
final class ProfileActivateCommandTest extends TestCase
{
    use RefreshHookDatabase;

    private const string BUILT_IN = 'agent';

    public function test_before_the_owner_signs_up_the_journal_installs_the_built_ins_and_an_unchanged_run_adds_none(): void
    {
        Profile::query()->delete();

        $this->mockArtisan('profile:activate')->assertSuccessful();
        $revisions = ProfileRevision::query()->count();
        $this->mockArtisan('profile:activate')->assertSuccessful();

        $this->assertTrue(Profile::query()->where('key', self::BUILT_IN)->exists());
        $this->assertSame($revisions, ProfileRevision::query()->count());
    }
}
