<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Shell;

use App\Deprecated\Http\Resolvers\Access\SourceRevocationsResolver;
use App\Deprecated\Sessions\Data\ProcessGrant;
use App\Deprecated\Shell\Commands\RevokeShellPermissions\RevokeShellPermissionsCommand;
use App\Deprecated\Shell\Data\ShellClassSet;
use App\Deprecated\Shell\Dtos\ShellPermission;
use App\Deprecated\Shell\Enums\ShellClass;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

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
        $main = ShellPermission::granted('role:main', ProcessGrant::everything());
        $this->journal->owner()->run(new RevokeShellPermissionsCommand($main->source, [ShellClass::Delete]));

        $narrowed = $main;

        foreach (SourceRevocationsResolver::of($main->source)->resolve() as $revocation) {
            $narrowed = $revocation->narrowing($narrowed);
        }

        $this->assertTrue($main->admits(ShellClassSet::of(ShellClass::Delete), ['rm', 'a']));
        $this->assertFalse($narrowed->admits(ShellClassSet::of(ShellClass::Delete), ['rm', 'a']));
        $this->assertTrue($narrowed->admits(ShellClassSet::of(ShellClass::Read), ['ls']));
    }
}
