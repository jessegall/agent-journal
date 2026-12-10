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
 * Each role runs only what its permissions and ceiling allow; denies heartbeat allows and revocations limit the next
 * admission.
 */
final class ShellPermissionsTest extends TestCase
{
    public function test_a_read_only_subagent_reads_and_uses_git_but_never_writes_or_validations(): void
    {
        $permissions = ShellPermission::granted('role:read-only', ProcessGrant::readingOnly());

        $this->assertTrue(
            $permissions->admits(ShellClassSet::of(ShellClass::Read, ShellClass::VersionControl), ['git', 'status']),
        );
        $this->assertFalse($permissions->admits(ShellClassSet::of(ShellClass::Write), ['touch', 'a']));
        $condition = $permissions->admits(
            ShellClassSet::of(ShellClass::Read, ShellClass::Verification),
            ['phpstan', 'analyse'],
        );
        $this->assertFalse(
            $condition,
        );
    }

    public function test_an_exact_allow_admits_only_that_invocation(): void
    {
        $grant = self::readingWith(ShellPattern::exact('curl', '--head', 'https://example.org/'));
        $permissions = ShellPermission::granted('role:read-only', $grant);
        $network = ShellClassSet::of(ShellClass::Network);

        $this->assertTrue($permissions->admits($network, ['curl', '--head', 'https://example.org/']));
        $this->assertFalse($permissions->admits($network, ['curl', '--head', 'https://example.com/']));
        $condition = $permissions->admits(
            ShellClassSet::of(ShellClass::Network, ShellClass::Write),
            ['curl', '-o', 'page', 'https://example.org/'],
        );
        $this->assertFalse(
            $condition,
        );
    }

    public function test_an_allow_never_lifts_the_read_only_ceiling(): void
    {
        $grant = self::readingWith(ShellPattern::exact('touch', 'notes.txt'));
        $permissions = ShellPermission::granted('role:read-only', $grant);

        $this->assertFalse($permissions->admits(ShellClassSet::of(ShellClass::Write), ['touch', 'notes.txt']));
    }

    private static function readingWith(ShellPattern $pattern): ProcessGrant
    {
        $grant = ProcessGrant::readingOnly();

        $allowedPatterns = ShellPatternSet::of($pattern);

        return new ProcessGrant(
            $grant->allowed,
            $grant->refused,
            $grant->ceiling,
            $allowedPatterns,
            $grant->refusedPatterns,
        );
    }
}
