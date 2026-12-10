<?php

declare(strict_types=1);

namespace Tests\Deprecated\Unit\Processes;

use App\Deprecated\Sessions\Data\ProcessGrant;
use App\Deprecated\Shell\Data\ShellClassSet;
use App\Deprecated\Shell\Data\ShellPattern;
use App\Deprecated\Shell\Data\ShellPatternSet;
use App\Deprecated\Shell\Dtos\ShellPermission;
use App\Deprecated\Shell\Enums\ShellClass;
use Tests\Deprecated\TestCase;

/**
 * What an agent may run comes from the profile its session was pinned to: the owner asking for another agent gets that
 * agent's ceiling, never its own, and a refused pattern beats an exact allow.
 */
final class ProfilePermissionsTest extends TestCase
{
    public function test_a_refused_pattern_beats_an_exact_allow(): void
    {
        $grants = ProcessGrant::everything();
        $denying = new ProcessGrant(
            $grants->allowed,
            $grants->refused,
            $grants->ceiling,
            ShellPatternSet::of(ShellPattern::exact('git', 'push')),
            ShellPatternSet::of(ShellPattern::exact('git', 'push')),
        );

        $permissions = ShellPermission::granted('profile:test@1', $denying);

        $this->assertFalse($permissions->admits(ShellClassSet::of(ShellClass::VersionControl), ['git', 'push']));
        $this->assertTrue($permissions->admits(ShellClassSet::of(ShellClass::VersionControl), ['git', 'status']));
    }
}
