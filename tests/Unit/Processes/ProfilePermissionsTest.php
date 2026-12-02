<?php

declare(strict_types=1);

namespace Tests\Unit\Processes;

use App\CommandRules\Data\CommandClassSet;
use App\CommandRules\Data\CommandPattern;
use App\CommandRules\Data\CommandPatternSet;
use App\CommandRules\Data\CommandPermissions;
use App\CommandRules\Enums\CommandClass;
use App\Models\Agents\Agent;
use App\Sessions\Data\ProcessGrants;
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
            CommandPatternSet::of(CommandPattern::exact('git', 'push')),
            CommandPatternSet::of(CommandPattern::exact('git', 'push')),
        );

        $permissions = CommandPermissions::granted('profile:test@1', $denying);

        $this->assertFalse($permissions->admits(CommandClassSet::of(CommandClass::VersionControl), ['git', 'push']));
        $this->assertTrue($permissions->admits(CommandClassSet::of(CommandClass::VersionControl), ['git', 'status']));
    }
}
