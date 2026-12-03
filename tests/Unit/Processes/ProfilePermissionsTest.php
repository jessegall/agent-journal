<?php

declare(strict_types=1);

namespace Tests\Unit\Processes;

use App\Agents\Models\Agent;
use App\Sessions\Data\ProcessGrants;
use App\Shell\Data\ShellClassSet;
use App\Shell\Data\ShellPattern;
use App\Shell\Data\ShellPatternSet;
use App\Shell\Data\ShellPermissions;
use App\Shell\Enums\ShellClass;
use Tests\TestCase;

/**
 * What an agent may run comes from the profile its session was pinned to: the owner asking for another agent gets that
 * agent's ceiling, never its own, and a refused pattern beats an exact allow.
 */
final class ProfilePermissionsTest extends TestCase
{
    public function test_a_refused_pattern_beats_an_exact_allow(): void
    {
        $grants = ProcessGrants::everything();
        $denying = new ProcessGrants(
            $grants->allowed,
            $grants->refused,
            $grants->ceiling,
            ShellPatternSet::of(ShellPattern::exact('git', 'push')),
            ShellPatternSet::of(ShellPattern::exact('git', 'push')),
        );

        $permissions = ShellPermissions::granted('profile:test@1', $denying);

        $this->assertFalse($permissions->admits(ShellClassSet::of(ShellClass::VersionControl), ['git', 'push']));
        $this->assertTrue($permissions->admits(ShellClassSet::of(ShellClass::VersionControl), ['git', 'status']));
    }
}
