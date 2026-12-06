<?php

declare(strict_types=1);

namespace Tests\Commands\Shell;

use App\Resolvers\Profiles\PermissionRevocationResolver;
use App\Sessions\Data\ProcessGrants;
use App\Shell\Commands\RevokeShellPermissions\RevokeShellPermissionsCommand;
use App\Shell\Data\ShellClassSet;
use App\Shell\Dtos\ShellPermissions;
use App\Shell\Enums\ShellClass;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * The owner revokes command classes from a permission source, which narrows its next admission while the classes
 * left stay admitted.
 */
#[TestsCommand(RevokeShellPermissionsCommand::class)]
final class RevokeShellPermissionsTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_a_deny_beats_a_class_allow_and_a_revocation_narrows_the_next_admission(): void
    {
        $main = ShellPermissions::granted('role:main', ProcessGrants::everything());
        $this->journal->owner()->run(new RevokeShellPermissionsCommand($main->source, [ShellClass::Delete]));

        $narrowed = PermissionRevocationResolver::afterRevocations($main)->resolve();

        $this->assertTrue($main->admits(ShellClassSet::of(ShellClass::Delete), ['rm', 'a']));
        $this->assertFalse($narrowed->admits(ShellClassSet::of(ShellClass::Delete), ['rm', 'a']));
        $this->assertTrue($narrowed->admits(ShellClassSet::of(ShellClass::Read), ['ls']));
    }
}
